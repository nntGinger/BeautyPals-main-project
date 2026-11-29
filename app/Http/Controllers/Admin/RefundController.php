<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfirmRefundRequest;
use App\Models\AuditLog;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use App\Models\VendorOrder;
use App\Services\Returns\ReturnRefundCalculator;
use App\Services\Returns\ReturnRefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RefundController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', VendorOrder::class);

        $returns = ReturnRequest::query()
            ->orderByDesc('id')
            ->paginate(15)
            ->through(fn (ReturnRequest $returnRequest) => $this->summary($returnRequest));

        return $request->prefers(['application/json', 'text/html']) === 'text/html'
            ? view('returns.index', ['returns' => $returns, 'role' => 'admin'])
            : response()->json($returns);
    }

    public function show(Request $request, ReturnRequest $returnRequest, ReturnRefundCalculator $calculator): JsonResponse|View
    {
        $this->authorize('view', $returnRequest->vendorOrder);
        $this->authorize('viewAny', AuditLog::class);
        $returnRequest->load([
            'customer:id,name,email',
            'vendorOrder.vendor:id,store_name',
            'items.orderItem:id,product_name,sku_code',
        ]);

        $quote = null;
        $quoteErrors = null;
        if ($returnRequest->status === ReturnStatus::INSPECTED->value) {
            try {
                $quote = $calculator->quote($returnRequest);
            } catch (ValidationException $exception) {
                $quoteErrors = $exception->errors();
            }
        }

        $confirmation = DB::table('return_refund_confirmations')
            ->where('return_request_id', $returnRequest->id)
            ->first(['reference', 'amount', 'confirmed_by', 'confirmed_at']);

        $logs = AuditLog::query()
            ->where('entity_type', 'return_request')
            ->where('entity_id', $returnRequest->id)
            ->orderByDesc('id')
            ->get(['id', 'actor_id', 'action', 'old_values', 'new_values', 'created_at']);

        if ($request->prefers(['application/json', 'text/html']) === 'text/html') {
            return view('returns.show', compact('returnRequest', 'quote', 'quoteErrors', 'confirmation', 'logs') + ['role' => 'admin']);
        }

        return response()->json(['data' => $this->summary($returnRequest) + [
            'customer' => $returnRequest->customer,
            'vendor' => $returnRequest->vendorOrder->vendor,
            'items' => $returnRequest->items->map(fn (ReturnItem $item) => [
                'order_item_id' => $item->order_item_id,
                'product_name' => $item->orderItem->product_name,
                'sku_code' => $item->orderItem->sku_code,
                'qty' => $item->qty,
            ]),
            'estimated_refund_amount' => $quote,
            'quote_errors' => $quoteErrors,
            'confirmation' => $confirmation,
            'audit_logs' => $logs,
        ]]);
    }

    public function confirm(
        ConfirmRefundRequest $request,
        ReturnRequest $returnRequest,
        ReturnRefundService $service
    ): JsonResponse|RedirectResponse {
        $confirmed = $service->confirmManualRefund(
            $request->user(),
            $returnRequest,
            $request->validated('reference'),
            $request->ip()
        );

        return $request->prefers(['application/json', 'text/html']) === 'text/html'
            ? to_route('admin.return-requests.show', $confirmed)
            : response()->json(['data' => $this->summary($confirmed)]);
    }

    private function summary(ReturnRequest $returnRequest): array
    {
        return [
            'id' => $returnRequest->id,
            'vendor_order_id' => $returnRequest->vendor_order_id,
            'customer_id' => $returnRequest->customer_id,
            'reason' => $returnRequest->reason,
            'status' => $returnRequest->status,
            'refund_amount' => $returnRequest->refund_amount,
            'created_at' => $returnRequest->created_at?->toISOString(),
        ];
    }
}
