<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Sku;
use App\Services\BatchService;
use App\Support\InventoryDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Batch::class);
        $batches = Batch::query()
            ->whereHas('sku.product', fn ($query) => $query->where('vendor_id', $request->user()->vendor->id))
            ->with('sku.product')->orderBy('exp_date')->orderBy('id')->paginate(15);

        return view('vendor.inventory.index', compact('batches'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Batch::class);

        $skus = Sku::query()
            ->whereHas('product', fn ($query) => $query->where('vendor_id', $request->user()->vendor->id))
            ->with('product')
            ->orderBy('sku_code')
            ->get();

        return view('vendor.inventory.create', compact('skus'));
    }

    public function store(Request $request, BatchService $service): RedirectResponse
    {
        $this->authorize('create', Batch::class);

        $today = InventoryDate::today();

        $validated = $request->validate([
            'sku_id' => ['required', 'integer', 'exists:skus,id'],
            'batch_no' => ['required', 'string', 'max:60'],
            'mfg_date' => ['required', 'date'],
            'exp_date' => ['required', 'date', 'after:'.$today, 'after_or_equal:mfg_date'],
            'qty_received' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'reason' => ['nullable', 'string', 'max:500'],
        ], [
            'sku_id.required' => 'Vui lòng chọn SKU cần nhập kho.',
            'batch_no.required' => 'Vui lòng nhập mã lô hàng.',
            'mfg_date.required' => 'Vui lòng chọn ngày sản xuất.',
            'exp_date.required' => 'Vui lòng chọn hạn sử dụng.',
            'exp_date.after' => 'Hạn sử dụng phải sau ngày hôm nay.',
            'exp_date.after_or_equal' => 'Hạn sử dụng phải lớn hơn hoặc bằng ngày sản xuất.',
            'qty_received.required' => 'Vui lòng nhập số lượng nhập kho.',
            'qty_received.min' => 'Số lượng nhập kho phải tối thiểu là 1.',
        ]);

        $sku = Sku::query()->with('product')->findOrFail((int) $validated['sku_id']);

        if ((int) $sku->product->vendor_id !== (int) $request->user()->vendor->id) {
            abort(403, 'Bạn không có quyền nhập kho cho SKU của cửa hàng khác.');
        }

        $batch = $service->createInbound(
            $sku,
            (string) $validated['batch_no'],
            (string) $validated['mfg_date'],
            (string) $validated['exp_date'],
            (int) $validated['qty_received'],
            (int) $request->user()->id,
            $validated['reason'] ?? null,
        );

        return to_route('vendor.inventory.show', $batch)->with('success', 'Đã nhập lô hàng mới vào tồn kho.');
    }

    public function show(Batch $batch): View
    {
        $this->authorize('view', $batch);
        $batch->load('sku.product');
        $movements = $batch->stockMovements()->with('creator')->orderByDesc('id')->paginate(15);

        return view('vendor.inventory.show', compact('batch', 'movements'));
    }

    public function adjust(Request $request, Batch $batch, BatchService $service): RedirectResponse
    {
        $this->authorize('adjust', $batch);
        $validated = $request->validate([
            'delta' => ['required', 'integer', 'between:-2147483648,2147483647', 'not_in:0'],
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Vui lòng nhập lý do điều chỉnh tồn kho.',
            'delta.not_in' => 'Số lượng điều chỉnh phải khác 0.',
        ]);
        $service->adjust($batch, (int) $validated['delta'], $validated['reason'], $request->user()->id);

        return to_route('vendor.inventory.show', $batch)->with('success', 'Đã điều chỉnh tồn kho và lưu lịch sử.');
    }
}
