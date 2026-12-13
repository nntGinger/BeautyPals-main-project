<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    /**
     * Validate voucher eligibility for a customer and subtotal, returning the voucher and discount amount.
     *
     * @return array{voucher: Voucher, discount: int}
     */
    public function validateFor(int $customerId, string $rawCode, int $subtotal, bool $lock = false): array
    {
        $code = strtoupper(trim($rawCode));

        if ($code === '') {
            throw ValidationException::withMessages([
                'voucher_code' => 'Vui lòng nhập mã giảm giá.',
            ]);
        }

        $query = Voucher::query()->where('code', $code);
        if ($lock) {
            $query->lockForUpdate();
        }

        $voucher = $query->first();

        if (! $voucher || $voucher->status !== 'active') {
            throw ValidationException::withMessages([
                'voucher_code' => 'Mã giảm giá không tồn tại hoặc đã ngừng áp dụng.',
            ]);
        }

        $now = now();
        if (($voucher->starts_at && $now->lt($voucher->starts_at)) || ($voucher->ends_at && $now->gt($voucher->ends_at))) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Mã giảm giá chưa đến thời gian áp dụng hoặc đã hết hạn.',
            ]);
        }

        if ($subtotal < (int) $voucher->min_order) {
            $minFormatted = number_format((int) $voucher->min_order, 0, ',', '.');
            throw ValidationException::withMessages([
                'voucher_code' => "Đơn hàng tối thiểu {$minFormatted} ₫ mới có thể dùng mã {$voucher->code}.",
            ]);
        }

        if ($voucher->usage_limit !== null && (int) $voucher->used_count >= (int) $voucher->usage_limit) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Mã giảm giá đã hết lượt sử dụng.',
            ]);
        }

        $alreadyUsed = VoucherRedemption::query()
            ->where('voucher_id', $voucher->id)
            ->where('user_id', $customerId)
            ->exists();

        if ($alreadyUsed) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Bạn đã sử dụng mã giảm giá này trước đó.',
            ]);
        }

        $discount = $this->calculateDiscount($voucher, $subtotal);

        return [
            'voucher' => $voucher,
            'discount' => $discount,
        ];
    }

    public function isFreeship(Voucher $voucher): bool
    {
        return $voucher->type === 'freeship'
            || str_starts_with(strtoupper((string) $voucher->code), 'FREESHIP');
    }

    /**
     * Validate up to 1 product discount voucher + 1 freeship voucher on the same order.
     *
     * @return array{
     *     items: array<int, array{voucher: Voucher, discount: int, kind: string}>,
     *     product_voucher: ?Voucher,
     *     freeship_voucher: ?Voucher,
     *     product_discount: int,
     *     freeship_discount: int,
     *     total_discount: int,
     * }
     */
    public function validateBundle(
        int $customerId,
        ?string $rawProductCode,
        ?string $rawFreeshipCode,
        int $subtotal,
        bool $lock = false,
    ): array {
        $productCode = $rawProductCode !== null ? strtoupper(trim($rawProductCode)) : '';
        $freeshipCode = $rawFreeshipCode !== null ? strtoupper(trim($rawFreeshipCode)) : '';

        if ($productCode !== '' && $freeshipCode !== '' && $productCode === $freeshipCode) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Không thể áp dụng cùng một mã giảm giá hai lần trên một đơn hàng.',
            ]);
        }

        $items = [];
        $productVoucher = null;
        $freeshipVoucher = null;
        $productDiscount = 0;
        $freeshipDiscount = 0;

        if ($productCode !== '') {
            $applied = $this->validateFor($customerId, $productCode, $subtotal, $lock);
            $v = $applied['voucher'];
            if ($freeshipCode !== '' && $this->isFreeship($v)) {
                throw ValidationException::withMessages([
                    'voucher_code' => 'Mỗi đơn hàng chỉ được áp dụng tối đa 1 mã Freeship.',
                ]);
            }
            $productVoucher = $v;
            $productDiscount = (int) $applied['discount'];
            $items[] = [
                'voucher' => $v,
                'discount' => $productDiscount,
                'kind' => $this->isFreeship($v) ? 'freeship' : 'product',
            ];
        }

        if ($freeshipCode !== '') {
            $applied = $this->validateFor($customerId, $freeshipCode, $subtotal, $lock);
            $v = $applied['voucher'];
            if (! $this->isFreeship($v)) {
                throw ValidationException::withMessages([
                    'freeship_voucher_code' => "Mã {$v->code} không phải là mã Freeship.",
                ]);
            }
            $freeshipVoucher = $v;
            $remaining = max(0, $subtotal - $productDiscount);
            $freeshipDiscount = min((int) $applied['discount'], $remaining);
            $items[] = [
                'voucher' => $v,
                'discount' => $freeshipDiscount,
                'kind' => 'freeship',
            ];
        }

        $totalDiscount = max(0, min($subtotal, $productDiscount + $freeshipDiscount));

        return [
            'items' => $items,
            'product_voucher' => $productVoucher,
            'freeship_voucher' => $freeshipVoucher,
            'product_discount' => $productDiscount,
            'freeship_discount' => $freeshipDiscount,
            'total_discount' => $totalDiscount,
        ];
    }

    public function calculateDiscount(Voucher $voucher, int $subtotal): int
    {
        if ($subtotal <= 0) {
            return 0;
        }

        if ($voucher->type === 'percent') {
            $discount = (int) floor($subtotal * (int) $voucher->value / 100);
            if ($voucher->max_discount !== null) {
                $discount = min($discount, (int) $voucher->max_discount);
            }
        } else {
            $discount = (int) $voucher->value;
        }

        return max(0, min($discount, $subtotal));
    }

    /**
     * Restore voucher usage when a full order is cancelled. Must be called inside a DB transaction.
     */
    public function releaseForOrder(Order $order): void
    {
        $redemptions = VoucherRedemption::query()
            ->where('order_id', $order->id)
            ->lockForUpdate()
            ->get();

        foreach ($redemptions as $redemption) {
            $voucher = Voucher::query()
                ->whereKey($redemption->voucher_id)
                ->lockForUpdate()
                ->first();

            if ($voucher && (int) $voucher->used_count > 0) {
                $voucher->decrement('used_count');
            }

            $redemption->delete();
        }
    }
}
