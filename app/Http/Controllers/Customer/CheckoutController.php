<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\CartException;
use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\CheckoutVoucher;
use App\Services\Inventory\InventoryException;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cartService): View|RedirectResponse
    {
        $userId = (int) $request->user()->id;

        try {
            $selection = $request->validate($this->selectionRules());
            $cartData = $this->summary($cartService, $userId, $selection);
        } catch (CartException|ValidationException $exception) {
            return to_route('customer.cart.index')->with('error', $exception->getMessage());
        }

        if ($cartData['vendors'] === []) {
            return to_route('customer.cart.index')
                ->with('error', 'Giỏ hàng đang trống. Vui lòng thêm sản phẩm trước khi đặt hàng.');
        }

        $addresses = Address::query()->where('user_id', $userId)
            ->orderByDesc('is_default')->orderByDesc('id')->get();

        return view('customer.checkout.index', [
            'cartData' => $cartData,
            'addresses' => $addresses,
            'selection' => $selection,
            'partialCheckout' => isset($selection['buy_now_sku'])
                || (isset($selection['item_ids'])
                    && $cartData['total_quantity'] < $cartService->getCartGroupedByVendor($userId)['total_quantity']),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function quote(Request $request, CartService $cartService, CheckoutVoucher $vouchers): JsonResponse
    {
        $selection = $request->validate([
            ...$this->selectionRules(),
            'voucher_code' => ['required', 'string', 'max:50'],
        ]);

        try {
            $subtotal = $this->summary($cartService, (int) $request->user()->id, $selection)['grand_total'];
        } catch (CartException $exception) {
            throw ValidationException::withMessages(['cart' => $exception->getMessage()]);
        }

        if ($subtotal <= 0) {
            throw ValidationException::withMessages(['cart' => 'Không có sản phẩm để áp dụng mã giảm giá.']);
        }

        $voucher = $vouchers->find($selection['voucher_code']);
        $discount = $vouchers->discount($voucher, $subtotal);

        return response()->json([
            'code' => $voucher->code,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
        ]);
    }

    public function store(Request $request, CheckoutService $checkoutService): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        $validated = $request->validate([
            ...$this->selectionRules(),
            'address_id' => ['required', 'integer', Rule::exists('addresses', 'id')->where('user_id', $userId)],
            'idempotency_key' => ['required', 'uuid'],
            'payment_method' => ['nullable', Rule::in(PaymentService::SUPPORTED_METHODS)],
            'voucher_code' => ['nullable', 'string', 'max:50'],
        ], [
            'address_id.required' => 'Vui lòng chọn địa chỉ nhận hàng.',
            'address_id.exists' => 'Địa chỉ nhận hàng không hợp lệ.',
            'idempotency_key.required' => 'Thiếu mã định danh giao dịch.',
            'idempotency_key.uuid' => 'Mã định danh giao dịch không hợp lệ.',
        ]);

        try {
            $order = $checkoutService->place(
                $userId,
                (int) $validated['address_id'],
                $validated['idempotency_key'],
                itemIds: $validated['item_ids'] ?? null,
                buyNow: isset($validated['buy_now_sku']) ? $validated : null,
                paymentMethod: $validated['payment_method'] ?? PaymentService::METHOD_COD,
                voucherCode: $validated['voucher_code'] ?? null,
            );
        } catch (CartException|InventoryException|PaymentException $exception) {
            throw ValidationException::withMessages(['cart' => $exception->getMessage()]);
        }

        if ($order->payment_method !== PaymentService::METHOD_COD && $order->payment_status !== 'paid') {
            $payment = $order->payments->where('method', $order->payment_method)->where('status', 'pending')->sortByDesc('id')->first();
            if ($payment !== null && $order->status !== 'cancelled') {
                return to_route('customer.payments.gateway', $payment);
            }
        }

        return to_route('customer.orders.show', $order)->with(
            'status',
            $order->payment_method === PaymentService::METHOD_COD
                ? 'Đặt hàng COD thành công! Mã đơn hàng: '.$order->order_code
                : 'Đã ghi nhận đơn hàng '.$order->order_code.'.',
        );
    }

    private function selectionRules(): array
    {
        return [
            'cart_selection' => ['nullable', 'in:1'],
            'item_ids' => ['required_if:cart_selection,1', 'array', 'min:1'],
            'item_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'buy_now_sku' => ['required_with:buy_now_qty', 'prohibits:item_ids', 'integer', 'min:1'],
            'buy_now_qty' => ['required_with:buy_now_sku', 'integer', 'min:1', 'max:4294967295'],
        ];
    }

    private function summary(CartService $cartService, int $userId, array $selection): array
    {
        if (isset($selection['buy_now_sku'])) {
            return $cartService->getBuyNowSummary((int) $selection['buy_now_sku'], (int) $selection['buy_now_qty']);
        }

        $itemIds = $selection['item_ids'] ?? null;
        $cart = $cartService->getCartGroupedByVendor($userId, $itemIds);
        $items = array_sum(array_map(fn ($vendor) => count($vendor['items']), $cart['vendors']));
        if ($itemIds !== null && $items !== count($itemIds)) {
            throw ValidationException::withMessages(['cart' => 'Các sản phẩm đã chọn không còn đầy đủ trong giỏ hàng.']);
        }

        return $cart;
    }
}
