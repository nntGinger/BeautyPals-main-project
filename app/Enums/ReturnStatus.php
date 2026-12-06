<?php

namespace App\Enums;

enum ReturnStatus: string
{
    case REQUESTED = 'requested';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case RECEIVED = 'received';
    case REFUNDED = 'refunded';
    case INSPECTED = 'inspected';

    public function label(): string
    {
        return match ($this) {
            self::REQUESTED => 'Chờ xử lý',
            self::APPROVED => 'Đã chấp nhận',
            self::REJECTED => 'Đã từ chối',
            self::RECEIVED => 'Đã nhận hàng trả',
            self::REFUNDED => 'Đã hoàn tiền',
            self::INSPECTED => 'Đã kiểm tra hàng trả',
        };
    }
}
