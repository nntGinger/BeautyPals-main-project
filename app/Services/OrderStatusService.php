<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Exceptions\InvalidTransitionException;
use App\Mail\OrderStatusChangedMail;
use App\Models\Order;
use App\Models\User;
use App\Models\VendorOrder;
use App\Services\Inventory\InventoryException;
use App\Services\Inventory\InventoryService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    public function __construct(
        private readonly OrderStateMachine $stateMachine,
        private readonly InventoryService $inventoryService,
    ) {}

    public function transition(
        VendorOrder $vendorOrder,
        OrderStatus|string $targetStatus,
        User $actor,
        ?string $reason = null,
    ): VendorOrder {
        return DB::transaction(function () use ($vendorOrder, $targetStatus, $actor, $reason): VendorOrder {
            $target = is_string($targetStatus) ? OrderStatus::from($targetStatus) : $targetStatus;
            $trimmedReason = $reason === null ? null : trim($reason);

            // Lock the parent first, consistently with customer cancellation and auto-completion.
            $order = Order::query()->lockForUpdate()->findOrFail($vendorOrder->order_id);
            $locked = $order->vendorOrders()->lockForUpdate()->findOrFail($vendorOrder->id);

            $this->stateMachine->assertCanTransition(OrderStatus::from($locked->status), $target);

            if (($target === OrderStatus::REJECTED && ($trimmedReason === null || $trimmedReason === ''))
                || mb_strlen($trimmedReason ?? '') > 255) {
                throw ValidationException::withMessages(['reason' => 'Vui lòng nhập lý do, tối đa 255 ký tự.']);
            }

            if ($target === OrderStatus::COMPLETED) {
                $hasOpenReturn = $locked->returnRequests()
                    ->whereNotIn('status', [ReturnStatus::REJECTED->value, ReturnStatus::REFUNDED->value])
                    ->lockForUpdate()
                    ->exists();

                if ($hasOpenReturn) {
                    throw ValidationException::withMessages([
                        'return' => 'Không thể hoàn tất đơn hàng khi đang có yêu cầu trả hàng chưa xử lý xong.',
                    ]);
                }
            }

            $updated = $this->stateMachine->transition(
                $locked->id,
                $target,
                $actor->id,
                $trimmedReason,
                $target === OrderStatus::CANCELLED ? $trimmedReason : null,
            );

            try {
                if ($target === OrderStatus::SHIPPED) {
                    $this->inventoryService->commitForVendorOrder($updated, $actor->id);
                } elseif (in_array($target, [OrderStatus::CANCELLED, OrderStatus::REJECTED], true)) {
                    $this->inventoryService->releaseForVendorOrder($updated, $actor->id);
                }
            } catch (InventoryException $exception) {
                throw ValidationException::withMessages(['status' => $exception->getMessage()]);
            }

            $this->deriveParentStatus($order);

            if ($actor->isVendor()) {
                app(NotificationService::class)->notify(
                    $order->customer,
                    'order_status_updated',
                    'Cập nhật trạng thái đơn hàng',
                    "Đơn {$updated->vo_code}: {$target->label()}.",
                    ['order_id' => $order->id, 'vendor_order_id' => $updated->id, 'status' => $target->value],
                );

                $customerEmail = $order->customer?->email;
                if ($customerEmail) {
                    DB::afterCommit(function () use ($customerEmail, $order, $updated, $target): void {
                        Mail::to($customerEmail)->queue(new OrderStatusChangedMail($order, $updated, $target));
                    });
                }
            }

            return $updated;
        }, 3);
    }

    public function cancelByCustomer(Order $order, User $customer, string $reason): void
    {
        DB::transaction(function () use ($order, $customer, $reason): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->customer_id !== $customer->id) {
                throw new AuthorizationException;
            }

            if ($locked->payment_method !== PaymentService::METHOD_COD
                && $locked->payment_status === PaymentStatus::PAID->value) {
                throw ValidationException::withMessages([
                    'order' => 'Đơn hàng đã thanh toán trực tuyến thành công, vui lòng liên hệ hỗ trợ để hủy và hoàn tiền.',
                ]);
            }

            $vendorOrders = $locked->vendorOrders()->orderBy('id')->lockForUpdate()->get();

            foreach ($vendorOrders as $vendorOrder) {
                if ($vendorOrder->status !== OrderStatus::PENDING->value) {
                    throw new InvalidTransitionException(OrderStatus::from($vendorOrder->status), OrderStatus::CANCELLED);
                }
            }

            foreach ($vendorOrders as $vendorOrder) {
                $this->transition($vendorOrder, OrderStatus::CANCELLED, $customer, $reason);
            }

            app(VoucherService::class)->releaseForOrder($locked);
        });
    }

    public function deriveParentStatus(Order $order): void
    {
        // Nested calls join the caller's transaction; standalone derivation also holds its locks until save.
        DB::transaction(function () use ($order): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $statuses = $locked->vendorOrders()->orderBy('id')->lockForUpdate()->pluck('status');
            $inactive = [OrderStatus::CANCELLED->value, OrderStatus::REJECTED->value];

            $locked->status = match (true) {
                $statuses->every(fn (string $status): bool => in_array($status, $inactive, true)) => 'cancelled',
                $statuses->every(fn (string $status): bool => $status === OrderStatus::PENDING->value) => 'pending',
                $statuses->contains(OrderStatus::COMPLETED->value)
                    && $statuses->every(fn (string $status): bool => in_array($status, [...$inactive, OrderStatus::COMPLETED->value], true)) => 'completed',
                default => 'processing',
            };

            if ($locked->status === 'completed'
                && $locked->payment_method === PaymentService::METHOD_COD
                && $locked->payment_status !== PaymentStatus::PAID->value) {
                $locked->payment_status = PaymentStatus::PAID->value;
                $locked->payments()
                    ->where('method', PaymentService::METHOD_COD)
                    ->where('status', '!=', PaymentStatus::PAID->value)
                    ->update([
                        'status' => PaymentStatus::PAID->value,
                        'paid_at' => now(),
                    ]);
            }

            $locked->save();

            if ($locked->status === 'cancelled') {
                app(VoucherService::class)->releaseForOrder($locked);
            }

            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
