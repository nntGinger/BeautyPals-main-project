<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Review;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, OrderItem $orderItem): RedirectResponse
    {
        $orderItem->load(['vendorOrder.order', 'sku', 'review']);

        $vendorOrder = $orderItem->vendorOrder;
        $order = $vendorOrder?->order;

        if (! $order || (int) $order->customer_id !== (int) $request->user()->id) {
            abort(403);
        }

        if ($vendorOrder->status !== 'completed') {
            return redirect()
                ->route('customer.orders.show', $order)
                ->with('error', 'Chỉ có thể đánh giá sản phẩm sau khi đơn hàng đã hoàn tất.');
        }

        if ($orderItem->review !== null) {
            return redirect()
                ->route('customer.orders.show', $order)
                ->with('error', 'Bạn đã đánh giá sản phẩm này rồi.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.between' => 'Điểm đánh giá phải từ 1 đến 5 sao.',
            'comment.max' => 'Nội dung đánh giá tối đa 1000 ký tự.',
        ]);

        $productId = $orderItem->sku?->product_id;
        if (! $productId) {
            return redirect()
                ->route('customer.orders.show', $order)
                ->with('error', 'Không xác định được sản phẩm để đánh giá.');
        }

        $comment = isset($validated['comment']) ? trim((string) $validated['comment']) : '';

        try {
            Review::query()->create([
                'order_item_id' => $orderItem->id,
                'product_id' => $productId,
                'customer_id' => $request->user()->id,
                'rating' => (int) $validated['rating'],
                'comment' => $comment !== '' ? $comment : null,
                'status' => 'visible',
            ]);
        } catch (QueryException) {
            return redirect()
                ->route('customer.orders.show', $order)
                ->with('error', 'Bạn đã đánh giá sản phẩm này rồi.');
        }

        return redirect()
            ->route('customer.orders.show', $order)
            ->with('status', 'Cảm ơn bạn đã gửi đánh giá sản phẩm!');
    }
}
