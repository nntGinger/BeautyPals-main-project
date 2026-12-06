<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Sku;
use App\Support\InventoryDate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatchService
{
    public function createInbound(
        Sku $sku,
        string $batchNo,
        string $mfgDate,
        string $expDate,
        int $qtyReceived,
        int $actorUserId,
        ?string $reason = null,
    ): Batch {
        $batchNo = trim($batchNo);
        $trimmedReason = trim((string) ($reason ?? ''));

        if ($batchNo === '' || mb_strlen($batchNo) > 60) {
            throw ValidationException::withMessages(['batch_no' => 'Vui lòng nhập mã lô hợp lệ, tối đa 60 ký tự.']);
        }

        if ($qtyReceived < 1 || $qtyReceived > 4294967295) {
            throw ValidationException::withMessages(['qty_received' => 'Số lượng nhập phải là số nguyên dương.']);
        }

        if ($expDate <= InventoryDate::today()) {
            throw ValidationException::withMessages(['exp_date' => 'Hạn sử dụng phải lớn hơn ngày hôm nay.']);
        }

        if ($expDate < $mfgDate) {
            throw ValidationException::withMessages(['exp_date' => 'Hạn sử dụng phải lớn hơn hoặc bằng ngày sản xuất.']);
        }

        if (mb_strlen($trimmedReason) > 500) {
            throw ValidationException::withMessages(['reason' => 'Ghi chú nhập kho tối đa 500 ký tự.']);
        }

        try {
            return DB::transaction(function () use ($sku, $batchNo, $mfgDate, $expDate, $qtyReceived, $actorUserId, $trimmedReason): Batch {
                $batch = Batch::query()->create([
                    'sku_id' => $sku->id,
                    'batch_no' => $batchNo,
                    'mfg_date' => $mfgDate,
                    'exp_date' => $expDate,
                    'qty_received' => $qtyReceived,
                    'qty_on_hand' => $qtyReceived,
                    'qty_reserved' => 0,
                    'status' => 'active',
                ]);

                $batch->stockMovements()->create([
                    'type' => 'inbound_purchase',
                    'qty' => $qtyReceived,
                    'reason' => $trimmedReason !== '' ? $trimmedReason : 'Nhập lô hàng mới',
                    'created_by' => $actorUserId,
                ]);

                return $batch;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'batch_no' => 'Mã lô này đã tồn tại cho SKU đã chọn.',
            ]);
        }
    }

    public function adjust(Batch $batch, int $delta, string $reason, int $actorUserId): Batch
    {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 500) {
            throw ValidationException::withMessages(['reason' => 'Vui lòng nhập lý do điều chỉnh, tối đa 500 ký tự.']);
        }

        if ($delta === 0) {
            throw ValidationException::withMessages(['delta' => 'Số lượng điều chỉnh phải khác 0.']);
        }

        return DB::transaction(function () use ($batch, $delta, $reason, $actorUserId): Batch {
            $locked = Batch::query()->lockForUpdate()->findOrFail($batch->id);
            $quantity = $locked->qty_on_hand + $delta;

            if ($quantity < $locked->qty_reserved) {
                throw ValidationException::withMessages([
                    'delta' => "Tồn sau điều chỉnh không được thấp hơn số lượng đang giữ chỗ ({$locked->qty_reserved}).",
                ]);
            }

            if ($quantity > 4294967295 || $delta < -2147483648 || $delta > 2147483647) {
                throw ValidationException::withMessages(['delta' => 'Số lượng điều chỉnh vượt giới hạn cho phép.']);
            }

            $locked->update(['qty_on_hand' => $quantity]);
            $locked->stockMovements()->create([
                'type' => 'adjust',
                'qty' => $delta,
                'reason' => $reason,
                'created_by' => $actorUserId,
            ]);

            return $locked;
        }, 3);
    }
}
