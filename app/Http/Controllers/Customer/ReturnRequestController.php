<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreReturnRequest;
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
    public function store(
        StoreReturnRequest $request,
        VendorOrder $vendorOrder,
        ReturnRequestService $service
    ): JsonResponse|RedirectResponse {
        $data = $request->validated();
        $returnRequest = $service->submit($request->user(), $vendorOrder, $data['reason'], $data['items']);

        if ($request->prefers(['application/json', 'text/html']) === 'text/html') {
            return to_route('customer.return-requests.show', $returnRequest);
        }

        return response()->json(
            ['data' => $this->detail($returnRequest)],
            201,
            ['Location' => route('customer.return-requests.show', $returnRequest)]
        );
    }

    public function index(Request $request): JsonResponse|View
    {
        $returns = ReturnRequest::query()
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->orderByDesc('id')
            ->paginate(10)
            ->through(fn (ReturnRequest $returnRequest) => $this->summary($returnRequest));

        return $request->prefers(['application/json', 'text/html']) === 'text/html'
            ? view('returns.index', ['returns' => $returns, 'role' => 'customer'])
            : response()->json($returns);
    }

    public function show(Request $request, string $returnRequest): JsonResponse|View
    {
        $ownedReturn = ReturnRequest::query()
            ->where('customer_id', $request->user()->id)
            ->with('items')
            ->findOrFail($returnRequest);

        return $request->prefers(['application/json', 'text/html']) === 'text/html'
            ? view('returns.show', ['returnRequest' => $ownedReturn->load('items.orderItem'), 'role' => 'customer'])
            : response()->json(['data' => $this->detail($ownedReturn)]);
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
            'updated_at' => $returnRequest->updated_at?->toISOString(),
            'handled_at' => $returnRequest->handled_at?->toISOString(),
        ];
    }

    private function detail(ReturnRequest $returnRequest): array
    {
        return $this->summary($returnRequest) + [
            'items' => $returnRequest->items->map(fn (ReturnItem $item) => [
                'order_item_id' => $item->order_item_id,
                'qty' => $item->qty,
            ]),
        ];
    }
}
