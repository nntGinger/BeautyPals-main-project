<?php

namespace App\Services\Returns;

use App\Enums\ReturnStatus;
use App\Models\Batch;
use App\Models\OrderItemAllocation;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VendorOrder;
use App\Services\NotificationService;
use App\Support\InventoryDate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnRequestService
{
    public function submit(
        User $customer,
        VendorOrder $vendorOrder,
        string $reason,
        array $lines
    ): ReturnRequest {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 500) {
            throw ValidationException::withMessages([
                'reason' => 'Lý do trả hàng phải có từ 1 đến 500 ký tự.',
            ]);
        }

        if ($lines === []) {
            throw ValidationException::withMessages([
                'items' => 'Vui lòng chọn sản phẩm cần trả.',
            ]);
        }

        return DB::transaction(function () use (
            $customer,
            $vendorOrder,
            $reason,
            $lines
        ): ReturnRequest {

            $lockedOrder = VendorOrder::query()
                ->lockForUpdate()
                ->findOrFail($vendorOrder->id);

            // Kiểm tra Customer sở hữu đơn hàng.
            if (
                (int) $lockedOrder->order->customer_id
                !== (int) $customer->id
            ) {
                throw new AuthorizationException(
                    'Bạn không có quyền yêu cầu trả đơn hàng này.'
                );
            }

            // Chỉ đơn đã giao được yêu cầu trả hàng.
            if ($lockedOrder->status !== 'delivered') {
                throw ValidationException::withMessages([
                    'order' => 'Chỉ được trả hàng khi đơn đã giao.',
                ]);
            }

            // Thời hạn trả hàng: 7 ngày từ lúc giao.
            $deliveredAt = $lockedOrder->delivered_at;

            if (
                $deliveredAt === null
                || $deliveredAt->isFuture()
                || now()->greaterThan(
                    $deliveredAt->copy()->addDays(7)
                )
            ) {
                throw ValidationException::withMessages([
                    'order' => 'Đơn hàng đã quá thời hạn trả hàng.',
                ]);
            }

            $validatedLines = [];
            $seen = [];

            foreach ($lines as $line) {
                if (! is_array($line)) {
                    throw ValidationException::withMessages([
                        'items' => 'Dữ liệu sản phẩm không hợp lệ.',
                    ]);
                }

                $itemId = filter_var(
                    $line['order_item_id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                $qty = filter_var(
                    $line['qty'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if ($itemId === false || $qty === false) {
                    throw ValidationException::withMessages([
                        'items' => 'Sản phẩm hoặc số lượng không hợp lệ.',
                    ]);
                }

                if (isset($seen[$itemId])) {
                    throw ValidationException::withMessages([
                        'items' => 'Sản phẩm bị chọn trùng.',
                    ]);
                }

                $seen[$itemId] = true;

                // Chỉ được trả sản phẩm thuộc VendorOrder này.
                $orderItem = $lockedOrder->items()
                    ->whereKey($itemId)
                    ->first();

                if ($orderItem === null) {
                    throw ValidationException::withMessages([
                        'items' => 'Sản phẩm không thuộc đơn hàng.',
                    ]);
                }

                // Trừ các lượng đã được yêu cầu trả trước đó.
                // Yêu cầu bị từ chối không chiếm số lượng trả.
                $previousQty = ReturnItem::query()
                    ->where('order_item_id', $itemId)
                    ->whereHas(
                        'returnRequest',
                        fn ($query) => $query
                            ->where('vendor_order_id', $lockedOrder->id)
                            ->where(
                                'status',
                                '!=',
                                ReturnStatus::REJECTED->value
                            )
                    )
                    ->sum('qty');

                if ($qty + $previousQty > $orderItem->qty) {
                    throw ValidationException::withMessages([
                        'items' => 'Số lượng trả vượt quá số lượng còn được trả.',
                    ]);
                }

                $validatedLines[] = [
                    'order_item_id' => $itemId,
                    'qty' => $qty,
                ];
            }

            // Chưa xử lý hoàn tiền tại bước gửi yêu cầu.
            $returnRequest = ReturnRequest::query()->create([
                'vendor_order_id' => $lockedOrder->id,
                'customer_id' => $customer->id,
                'reason' => $reason,
                'status' => ReturnStatus::REQUESTED->value,
                'refund_amount' => 0,
            ]);

            foreach ($validatedLines as $line) {
                $returnRequest->items()->create([
                    'order_item_id' => $line['order_item_id'],
                    'batch_id' => null,
                    'qty' => $line['qty'],
                    'restock' => false,
                ]);
            }

            if ($lockedOrder->vendor?->owner !== null) {
                app(NotificationService::class)->notify(
                    $lockedOrder->vendor->owner,
                    'return_requested',
                    'Yêu cầu trả hàng mới',
                    "Đơn {$lockedOrder->vo_code} có yêu cầu trả hàng #{$returnRequest->id}.",
                    ['return_request_id' => $returnRequest->id, 'vendor_order_id' => $lockedOrder->id],
                );
            }

            return $returnRequest->load('items');
        }, 3);
    }

    public function decide(
        User $actor,
        ReturnRequest $returnRequest,
        bool $approve
    ): ReturnRequest {
        return DB::transaction(function () use (
            $actor,
            $returnRequest,
            $approve
        ): ReturnRequest {

            // Khóa VendorOrder trước để giữ thứ tự khóa
            // thống nhất với phương thức submit().
            $vendorOrder = VendorOrder::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->vendor_order_id);

            $vendor = $vendorOrder->vendor;

            // Chỉ Vendor sở hữu đơn hàng được xét duyệt.
            if (
                $actor->role !== 'vendor'
                || (int) $vendor->owner_user_id !== (int) $actor->id
                || $vendor->status !== 'approved'
            ) {
                throw new AuthorizationException(
                    'Bạn không có quyền xử lý yêu cầu trả hàng này.'
                );
            }

            // Khóa yêu cầu để chống xét duyệt đồng thời.
            $lockedRequest = ReturnRequest::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->id);

            // Chỉ được xử lý yêu cầu đang chờ.
            if (
                $lockedRequest->status
                !== ReturnStatus::REQUESTED->value
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Yêu cầu đã được xử lý trước đó.',
                ]);
            }

            $lockedRequest->update([
                'status' => $approve
                    ? ReturnStatus::APPROVED->value
                    : ReturnStatus::REJECTED->value,
                'handled_by' => $actor->id,
                'handled_at' => now(),
            ]);

            if ($lockedRequest->customer !== null) {
                app(NotificationService::class)->notify(
                    $lockedRequest->customer,
                    $approve ? 'return_approved' : 'return_rejected',
                    $approve ? 'Yêu cầu trả hàng được duyệt' : 'Yêu cầu trả hàng bị từ chối',
                    $approve
                        ? "Yêu cầu trả hàng #{$lockedRequest->id} đã được cửa hàng chấp nhận."
                        : "Yêu cầu trả hàng #{$lockedRequest->id} đã bị cửa hàng từ chối.",
                    ['return_request_id' => $lockedRequest->id, 'vendor_order_id' => $vendorOrder->id],
                );
            }

            return $lockedRequest->refresh();

        }, 3);
    }

    public function receive(
        User $actor,
        ReturnRequest $returnRequest
    ): ReturnRequest {
        return DB::transaction(function () use (
            $actor,
            $returnRequest
        ): ReturnRequest {

            // Giữ thứ tự khóa giống submit() và decide().
            $vendorOrder = VendorOrder::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->vendor_order_id);

            $vendor = $vendorOrder->vendor;

            if (
                $actor->role !== 'vendor'
                || (int) $vendor->owner_user_id !== (int) $actor->id
                || $vendor->status !== 'approved'
            ) {
                throw new AuthorizationException(
                    'Bạn không có quyền nhận hàng trả này.'
                );
            }

            $lockedRequest = ReturnRequest::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->id);

            if (
                (int) $lockedRequest->vendor_order_id
                !== (int) $vendorOrder->id
            ) {
                throw new AuthorizationException;
            }

            // Chỉ nhận hàng khi yêu cầu đã được chấp nhận.
            if (
                $lockedRequest->status
                !== ReturnStatus::APPROVED->value
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Yêu cầu chưa được duyệt hoặc đã nhận hàng.',
                ]);
            }

            $lockedRequest->update([
                'status' => ReturnStatus::RECEIVED->value,
            ]);

            // Chưa cộng tồn kho tại đây.
            // Việc nhập lại hàng phải qua bước kiểm tra chất lượng.

            return $lockedRequest->refresh();

        }, 3);
    }

    public function inspectAndRestock(
        User $actor,
        ReturnRequest $returnRequest,
        array $restockPlan
    ): ReturnRequest {
        return DB::transaction(function () use (
            $actor,
            $returnRequest,
            $restockPlan
        ): ReturnRequest {
            $vendorOrder = VendorOrder::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->vendor_order_id);

            $vendor = $vendorOrder->vendor;

            if (
                $actor->role !== 'vendor'
                || (int) $vendor->owner_user_id !== (int) $actor->id
                || $vendor->status !== 'approved'
            ) {
                throw new AuthorizationException(
                    'Bạn không có quyền kiểm tra hàng trả.'
                );
            }

            $lockedRequest = ReturnRequest::query()
                ->lockForUpdate()
                ->findOrFail($returnRequest->id);

            if ($lockedRequest->status !== ReturnStatus::RECEIVED->value) {
                throw ValidationException::withMessages([
                    'status' => 'Yêu cầu chưa nhận hàng hoặc đã kiểm tra.',
                ]);
            }

            $returnItems = $lockedRequest->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Mỗi ReturnItem phải có một quyết định kiểm tra.
            // Mảng rỗng nghĩa là hàng không đạt điều kiện nhập kho.
            if (count($restockPlan) !== $returnItems->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Chưa kiểm tra đầy đủ sản phẩm trả.',
                ]);
            }

            foreach ($returnItems as $returnItem) {
                if (
                    ! array_key_exists($returnItem->id, $restockPlan)
                    || ! is_array($restockPlan[$returnItem->id])
                ) {
                    throw ValidationException::withMessages([
                        'items' => 'Dữ liệu kiểm tra không hợp lệ.',
                    ]);
                }

                $orderItem = $vendorOrder->items()
                    ->whereKey($returnItem->order_item_id)
                    ->first();

                if ($orderItem === null) {
                    throw ValidationException::withMessages([
                        'items' => 'Sản phẩm không thuộc đơn hàng.',
                    ]);
                }

                $batches = $restockPlan[$returnItem->id];
                $totalRestocked = 0;

                // Sắp xếp để khóa Batch theo thứ tự ổn định.
                ksort($batches, SORT_NUMERIC);

                foreach ($batches as $batchId => $qty) {
                    if (
                        ! ctype_digit((string) $batchId)
                        || (int) $batchId <= 0
                        || ! is_int($qty)
                        || $qty <= 0
                    ) {
                        throw ValidationException::withMessages([
                            'items' => 'Batch hoặc số lượng không hợp lệ.',
                        ]);
                    }

                    $batchId = (int) $batchId;
                    $totalRestocked += $qty;

                    if ($totalRestocked > (int) $returnItem->qty) {
                        throw ValidationException::withMessages([
                            'items' => 'Số lượng hoàn kho vượt số lượng trả.',
                        ]);
                    }

                    $allocation = OrderItemAllocation::query()
                        ->where('order_item_id', $orderItem->id)
                        ->where('batch_id', $batchId)
                        ->where('status', 'committed')
                        ->lockForUpdate()
                        ->first();

                    if ($allocation === null) {
                        throw ValidationException::withMessages([
                            'items' => 'Batch không thuộc lô đã xuất.',
                        ]);
                    }

                    $batch = Batch::query()
                        ->lockForUpdate()
                        ->findOrFail($batchId);

                    if (
                        (int) $batch->sku_id !== (int) $orderItem->sku_id
                        || $batch->status !== 'active'
                        || $batch->exp_date->toDateString() <= InventoryDate::today()
                    ) {
                        throw ValidationException::withMessages([
                            'items' => 'Batch không đủ điều kiện nhập lại kho.',
                        ]);
                    }

                    // Tổng số lượng đã hoàn kho từ các yêu cầu trước.
                    $previousRestocked = StockMovement::query()
                        ->where('type', 'return')
                        ->where('ref_type', 'return_item')
                        ->where('batch_id', $batchId)
                        ->whereIn(
                            'ref_id',
                            ReturnItem::query()
                                ->select('id')
                                ->where('order_item_id', $orderItem->id)
                        )
                        ->sum('qty');

                    if (
                        $previousRestocked + $qty
                        > (int) $allocation->qty
                    ) {
                        throw ValidationException::withMessages([
                            'items' => 'Lượng hoàn kho vượt lượng đã xuất từ Batch.',
                        ]);
                    }

                    $batch->increment('qty_on_hand', $qty);

                    StockMovement::query()->create([
                        'batch_id' => $batchId,
                        'type' => 'return',
                        'qty' => $qty,
                        'ref_type' => 'return_item',
                        'ref_id' => $returnItem->id,
                        'created_by' => $actor->id,
                    ]);
                }

                $returnItem->update([
                    'restock' => $totalRestocked > 0,
                    'batch_id' => count($batches) === 1
                        ? (int) array_key_first($batches)
                        : null,
                ]);
            }

            $lockedRequest->update([
                'status' => ReturnStatus::INSPECTED->value,
            ]);

            return $lockedRequest->refresh()->load('items');
        }, 3);
    }
}
