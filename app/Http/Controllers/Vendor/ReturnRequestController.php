<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\DecideReturnRequest;
use App\Http\Requests\Vendor\InspectReturnRequest;
use App\Models\OrderItemAllocation;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use App\Models\VendorOrder;
use App\Services\Returns\ReturnRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReturnRequestController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', VendorOrder::class);
        $vendorId = $request->user()->vendor->id;
        $returns = ReturnRequest::query()
            ->whereHas('vendorOrder', fn ($query) => $query->where('vendor_id', $vendorId))
            ->orderByDesc('id')
            ->paginate(15)
            ->through(fn (ReturnRequest $returnRequest) => $this->summary($returnRequest));

        return $request->prefers(['application/json', 'text/html']) === 'text/html'
            ? view('returns.index', ['returns' => $returns, 'role' => 'vendor'])
            : response()->json($returns);
    }

    public function show(Request $request, ReturnRequest $returnRequest): JsonResponse|View
    {
        $this->authorize('view', $returnRequest->vendorOrder);

        if ($request->prefers(['application/json', 'text/html']) === 'text/html') {
            return view('returns.show', [
                'returnRequest' => $returnRequest->load('items.orderItem.allocations'),
                'role' => 'vendor',
            ]);
        }

        return $this->detail($returnRequest);
    }

    public function decide(DecideReturnRequest $request, ReturnRequest $returnRequest, ReturnRequestService $service): JsonResponse|RedirectResponse
    {
        $updated = $service->decide($request->user(), $returnRequest, $request->boolean('approve'));

        return $this->afterUpdate($request, $updated);
    }

    public function receive(Request $request, ReturnRequest $returnRequest, ReturnRequestService $service): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $returnRequest->vendorOrder);
        $updated = $service->receive($request->user(), $returnRequest);

        return $this->afterUpdate($request, $updated);
    }

    public function inspect(InspectReturnRequest $request, ReturnRequest $returnRequest, ReturnRequestService $service): JsonResponse|RedirectResponse
    {
        $updated = $service->inspectAndRestock($request->user(), $returnRequest, $request->restockPlan());

        return $this->afterUpdate($request, $updated);
    }

    private function afterUpdate(Request $request, ReturnRequest $returnRequest): JsonResponse|RedirectResponse
    {
        return $request->prefers(['application/json', 'text/html']) === 'text/html'
            ? to_route('vendor.return-requests.show', $returnRequest)
            : $this->detail($returnRequest);
    }

    private function summary(ReturnRequest $returnRequest): array
    {
        return [
            'id' => $returnRequest->id,
            'vendor_order_id' => $returnRequest->vendor_order_id,
            'reason' => $returnRequest->reason,
            'status' => $returnRequest->status,
            'refund_amount' => $returnRequest->refund_amount,
            'created_at' => $returnRequest->created_at?->toISOString(),
            'handled_at' => $returnRequest->handled_at?->toISOString(),
        ];
    }

    private function detail(ReturnRequest $returnRequest): JsonResponse
    {
        $returnRequest->load([
            'items.orderItem.allocations' => fn ($query) => $query->where('status', 'committed')->orderBy('id'),
        ]);

        return response()->json(['data' => $this->summary($returnRequest) + [
            'items' => $returnRequest->items->map(fn (ReturnItem $item) => [
                'id' => $item->id,
                'order_item_id' => $item->order_item_id,
                'qty' => $item->qty,
                'restock' => $item->restock,
                'batch_id' => $item->batch_id,
                'original_allocations' => $item->orderItem->allocations->map(fn (OrderItemAllocation $allocation) => [
                    'batch_id' => $allocation->batch_id,
                    'qty' => $allocation->qty,
                ]),
            ]),
        ]]);
    }
}
