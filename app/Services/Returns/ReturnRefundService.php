<?php

namespace App\Services\Returns;

use App\Enums\ReturnStatus;
use App\Models\AuditLog;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Models\VendorOrder;
use App\Services\NotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnRefundService
{
    public function __construct(
        private readonly ReturnRefundCalculator $calculator
    ) {}

    public function confirmManualRefund(
        User $admin,
        ReturnRequest $returnRequest,
        string $reference,
        ?string $ip = null
    ): ReturnRequest {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException(
                'Chỉ Admin được xác nhận hoàn tiền.'
            );
        }

        $reference = trim($reference);

        if ($reference === '' || mb_strlen($reference) > 100) {
            throw ValidationException::withMessages([
                'reference' => 'Mã tham chiếu hoàn tiền phải có từ 1 đến 100 ký tự.',
            ]);
        }

        return DB::transaction(function () use (
            $admin,
            $returnRequest,
            $reference,
            $ip
        ): ReturnRequest {
            // Khóa VendorOrder trước, giống các thao tác Return.
            $vendorOrder = VendorOrder::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->vendor_order_id);

            $lockedRequest = ReturnRequest::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->id);

            if (
                (int) $lockedRequest->vendor_order_id
                !== (int) $vendorOrder->id
            ) {
                throw new AuthorizationException;
            }

            if (
                $lockedRequest->status
                !== ReturnStatus::INSPECTED->value
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Yêu cầu chưa được kiểm tra hoặc đã hoàn tiền.',
                ]);
            }

            // Tính lại bên trong transaction.
            $amount = $this->calculator->quote($lockedRequest);

            $previousRefundTotal = (int) ReturnRequest::query()
                ->where('vendor_order_id', $vendorOrder->id)
                ->where('status', ReturnStatus::REFUNDED->value)
                ->sum('refund_amount');

            if (
                $amount <= 0
                || $previousRefundTotal + $amount
                    > (int) $vendorOrder->total
            ) {
                throw ValidationException::withMessages([
                    'refund' => 'Số tiền hoàn không hợp lệ.',
                ]);
            }

            try {
                DB::table('return_refund_confirmations')->insert([
                    'return_request_id' => $lockedRequest->id,
                    'reference' => $reference,
                    'amount' => $amount,
                    'confirmed_by' => $admin->id,
                    'confirmed_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                throw ValidationException::withMessages([
                    'reference' => 'Mã hoàn tiền đã được sử dụng hoặc yêu cầu đã được xác nhận.',
                ]);
            }

            $oldValues = [
                'status' => $lockedRequest->status,
                'refund_amount' => (int) $lockedRequest->refund_amount,
            ];

            $lockedRequest->update([
                'status' => ReturnStatus::REFUNDED->value,
                'refund_amount' => $amount,
            ]);

            AuditLog::query()->create([
                'actor_id' => $admin->id,
                'action' => 'return_refund.confirmed',
                'entity_type' => 'return_request',
                'entity_id' => $lockedRequest->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'status' => ReturnStatus::REFUNDED->value,
                    'refund_amount' => $amount,
                    'reference' => $reference,
                    'vendor_order_id' => $vendorOrder->id,
                ],
                'ip' => $ip,
            ]);

            if ($lockedRequest->customer !== null) {
                app(NotificationService::class)->notify(
                    $lockedRequest->customer,
                    'return_refunded',
                    'Đã xác nhận hoàn tiền',
                    "Yêu cầu trả hàng #{$lockedRequest->id} đã được hoàn ".number_format($amount, 0, ',', '.')." ₫ (Mã: {$reference}).",
                    [
                        'return_request_id' => $lockedRequest->id,
                        'vendor_order_id' => $vendorOrder->id,
                        'refund_amount' => $amount,
                        'reference' => $reference,
                    ],
                );
            }

            return $lockedRequest->refresh();
        }, 3);
    }
}
