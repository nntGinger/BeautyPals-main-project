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
