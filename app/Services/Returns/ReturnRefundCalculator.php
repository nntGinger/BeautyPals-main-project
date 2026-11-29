<?php

namespace App\Services\Returns;

use App\Enums\ReturnStatus;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use Illuminate\Validation\ValidationException;

class ReturnRefundCalculator
{
    public function quote(ReturnRequest $request): int
    {
        if ($request->status !== ReturnStatus::INSPECTED->value) {
            throw ValidationException::withMessages([
                'status' => 'Hàng trả chưa được kiểm tra.',
            ]);
        }

        $vendorOrder = $request->vendorOrder;

        $orderItems = $vendorOrder->items()
            ->orderBy('id')
            ->get();

        $subtotal = (int) $orderItems->sum('line_total');
        $discount = (int) $vendorOrder->discount;

        if (
            $subtotal <= 0 ||
            $discount < 0 ||
            $discount > $subtotal
        ) {
            throw ValidationException::withMessages([
                'refund' => 'Giá trị đơn hàng không hợp lệ.',
            ]);
        }

        // Phân bổ giảm giá theo từng dòng sản phẩm.
        $netAmounts = [];
        $runningGross = 0;
        $previousDiscount = 0;

        foreach ($orderItems as $item) {
            $runningGross += (int) $item->line_total;

            $discountThrough = intdiv(
                $runningGross * $discount,
                $subtotal
            );

            $lineDiscount = $discountThrough - $previousDiscount;
            $previousDiscount = $discountThrough;

            $netAmounts[$item->id] =
                (int) $item->line_total - $lineDiscount;
        }

        $amount = 0;
        $returnItems = $request->items()->get();

        if ($returnItems->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Yêu cầu không có sản phẩm trả.',
            ]);
        }

        foreach ($returnItems as $returnItem) {
            $orderItem = $orderItems->firstWhere(
                'id',
                $returnItem->order_item_id
            );

            if ($orderItem === null) {
                throw ValidationException::withMessages([
                    'items' => 'Sản phẩm trả không thuộc đơn.',
                ]);
            }

            $purchasedQty = (int) $orderItem->qty;
            $returnedQty = (int) $returnItem->qty;

            // Số lượng đã được xác nhận hoàn tiền trước đó.
            $refundedQty = (int) ReturnItem::query()
                ->where('order_item_id', $orderItem->id)
                ->whereHas(
                    'returnRequest',
                    fn ($query) => $query->where(
                        'status',
                        ReturnStatus::REFUNDED->value
                    )
                )
                ->sum('qty');

            if (
                $purchasedQty <= 0 ||
                $returnedQty <= 0 ||
                $refundedQty + $returnedQty > $purchasedQty
            ) {
                throw ValidationException::withMessages([
                    'items' => 'Số lượng hoàn tiền không hợp lệ.',
                ]);
            }

            $netLine = $netAmounts[$orderItem->id];

            // Chênh lệch hai tổng lũy kế tránh mất 1đ
            // khi khách trả nhiều lần.
            $before = intdiv(
                $netLine * $refundedQty,
                $purchasedQty
            );

            $after = intdiv(
                $netLine * ($refundedQty + $returnedQty),
                $purchasedQty
            );

            $amount += $after - $before;
        }

        return $amount;
    }
}
