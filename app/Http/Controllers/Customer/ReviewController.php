<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function create(OrderItem $orderItem): View|RedirectResponse
    {
        Gate::authorize('create', [Review::class, $orderItem]);

        if ($orderItem->review()->exists()) {
            return to_route('customer.orders.show', $orderItem->vendorOrder->order)
                ->with('error', 'Bạn đã đánh giá dòng sản phẩm này.');
        }

        return view('customer.reviews.create', ['item' => $orderItem]);
    }

    public function store(Request $request, OrderItem $orderItem): RedirectResponse
    {
        $orderItem->load(['vendorOrder.order', 'sku']);
        $vendorOrder = $orderItem->vendorOrder;
        $order = $vendorOrder?->order;

        if (! $order || (int) $order->customer_id !== (int) $request->user()->id) {
            abort(403);
        }

        if (! in_array($vendorOrder->status, ['delivered', 'completed'], true)) {
            if ($request->expectsJson()) {
                abort(403);
            }

            return to_route('customer.orders.show', $order)
                ->with('error', 'Chỉ có thể đánh giá sản phẩm sau khi đơn hàng đã giao hoặc hoàn tất.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ], [
            'rating.required' => 'Vui lòng chọn số sao.',
            'rating.integer' => 'Số sao phải là số nguyên.',
            'rating.between' => 'Vui lòng chọn từ 1 đến 5 sao.',
            'comment.max' => 'Nội dung đánh giá tối đa 2.000 ký tự.',
        ]);

        $comment = isset($data['comment']) ? trim((string) $data['comment']) : '';

        $review = Review::query()->firstOrCreate(
            ['order_item_id' => $orderItem->id],
            [
                'product_id' => $orderItem->sku->product_id,
                'customer_id' => $request->user()->id,
                'rating' => (int) $data['rating'],
                'comment' => $comment !== '' ? $comment : null,
                'status' => 'visible',
            ],
        );

        $response = to_route('customer.orders.show', $order);

        return $review->wasRecentlyCreated
            ? $response->with('success', 'Đã gửi đánh giá sản phẩm.')->with('status', 'Đã gửi đánh giá sản phẩm.')
            : $response->with('error', 'Bạn đã đánh giá dòng sản phẩm này.');
    }
}
