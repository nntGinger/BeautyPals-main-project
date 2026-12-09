<?php

namespace App\Services;

use App\Models\Voucher;
use Brick\Math\BigInteger;
use Illuminate\Validation\ValidationException;

class CheckoutVoucher
{
    public function find(string $code, bool $lock = false): Voucher
    {
        $voucher = Voucher::query()
            ->where('code', strtoupper(trim($code)))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        if ($voucher === null) {
            throw ValidationException::withMessages(['voucher_code' => 'Mã giảm giá không tồn tại.']);
        }

        return $voucher;
    }

    public function discount(Voucher $voucher, int $subtotal): int
    {
        $now = now();
        $error = match (true) {
            $voucher->status === 'expired' || $voucher->ends_at?->lt($now) => 'Mã giảm giá đã hết hạn.',
            $voucher->status !== 'active' || $voucher->starts_at?->gt($now) => 'Mã giảm giá chưa có hiệu lực.',
            $voucher->usage_limit !== null && $voucher->used_count >= $voucher->usage_limit => 'Mã giảm giá đã hết lượt sử dụng.',
            $subtotal < $voucher->min_order => 'Đơn hàng cần tối thiểu '.number_format($voucher->min_order, 0, ',', '.').' đ để áp dụng mã.',
            default => null,
        };
        if ($error !== null) {
            throw ValidationException::withMessages(['voucher_code' => $error]);
        }

        $amount = $voucher->type === 'percent'
            ? BigInteger::of($subtotal)->multipliedBy(min(100, $voucher->value))->quotient(100)->toInt()
            : $voucher->value;

        return min($subtotal, $amount, $voucher->max_discount ?? $subtotal);
    }
}
