<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\CartException;
use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Voucher;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\Inventory\InventoryException;
use App\Services\PaymentService;
use App\Services\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /**
     * Display the checkout page.
     */
    public function index(
        Request $request,
        CartService $cartService
    ): View|RedirectResponse {
        $userId = (int) $request->user()->id;
        $selectedSkuIds = $this->parseSkuIds($request->query('sku_ids'));

        // Get the customer's multi-vendor cart (all items or only selected SKUs).
        $cartData = $cartService->getCartGroupedByVendor(
            $userId,
            $selectedSkuIds,
        );

        // Prevent checkout when the cart or selection is empty.
        if (empty($cartData['vendors'])) {
            return redirect()
                ->route('customer.cart.index')
                ->with(
                    'error',
                    $selectedSkuIds !== null
                        ? 'Không tìm thấy sản phẩm đã chọn trong giỏ hàng. Vui lòng chọn lại.'
                        : 'Giỏ hàng đang trống. Vui lòng thêm sản phẩm trước khi đặt hàng.'
                );
        }

        $unselectedCartCount = 0;
        if ($selectedSkuIds !== null) {
            $fullCart = $cartService->getCartGroupedByVendor($userId);
            $unselectedCartCount = max(0, (int) $fullCart['total_quantity'] - (int) $cartData['total_quantity']);
        }

        // Get only addresses owned by this customer.
        $addresses = Address::query()
            ->where('user_id', $userId)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        // Generate a unique key for the checkout attempt.
        $idempotencyKey = (string) Str::uuid();

        $availableVouchers = Schema::hasTable('vouchers')
            ? Voucher::query()
                ->where('status', 'active')
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>=', now())
                ->orderBy('min_order')
                ->limit(4)
                ->get(['code', 'type', 'value', 'max_discount', 'min_order'])
            : collect();

        return view('customer.checkout.index', [
            'cartData' => $cartData,
            'addresses' => $addresses,
            'idempotencyKey' => $idempotencyKey,
            'availableVouchers' => $availableVouchers,
            'selectedSkuIds' => $selectedSkuIds,
            'unselectedCartCount' => $unselectedCartCount,
        ]);
    }

    /**
     * Preview a voucher code against the customer's current cart subtotal.
     */
    public function previewVoucher(
        Request $request,
        CartService $cartService,
        VoucherService $voucherService,
    ): JsonResponse {
        $userId = (int) $request->user()->id;
        $selectedSkuIds = $this->parseSkuIds($request->input('selected_sku_ids'));
        $cartData = $cartService->getCartGroupedByVendor($userId, $selectedSkuIds);

        if (empty($cartData['vendors'])) {
            return response()->json([
                'ok' => false,
                'message' => 'Giỏ hàng của bạn đang trống.',
            ], 422);
        }

        $subtotal = (int) $cartData['grand_total'];
        $rawCode = (string) $request->input('voucher_code', '');

        try {
            $applied = $voucherService->validateFor($userId, $rawCode, $subtotal, false);
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->validator->errors()->first('voucher_code') ?: 'Mã giảm giá không hợp lệ.',
            ], 422);
        }

        $discount = (int) $applied['discount'];
        $grandTotal = max(0, $subtotal - $discount);

        return response()->json([
            'ok' => true,
            'code' => $applied['voucher']->code,
            'discount' => $discount,
            'grand_total' => $grandTotal,
            'message' => 'Đã áp dụng mã '.$applied['voucher']->code.' (-'.number_format($discount, 0, ',', '.').' ₫).',
        ]);
    }

    /**
     * Submit an order (COD or simulated online gateway).
     */
    public function store(
        Request $request
    ): RedirectResponse {
        $userId = (int) $request->user()->id;

        // Validate the selected address, voucher, payment method, and idempotency key.
        $validated = $request->validate([
            'address_id' => [
                'required',
                'integer',
                Rule::exists('addresses', 'id')
                    ->where('user_id', $userId),
            ],
            'idempotency_key' => [
                'required',
                'uuid',
            ],
            'voucher_code' => [
                'nullable',
                'string',
                'max:40',
            ],
            'payment_method' => [
                'nullable',
                'string',
                Rule::in(PaymentService::SUPPORTED_METHODS),
            ],
            'selected_sku_ids' => [
                'nullable',
                'array',
            ],
            'selected_sku_ids.*' => [
                'integer',
                'min:1',
            ],
        ], [
            'address_id.required' => 'Vui lòng chọn địa chỉ nhận hàng.',
            'address_id.exists' => 'Địa chỉ nhận hàng không hợp lệ.',
            'idempotency_key.required' => 'Thiếu mã định danh giao dịch.',
            'idempotency_key.uuid' => 'Mã định danh giao dịch không hợp lệ.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ.',
        ]);

        if (
            ! class_exists(CheckoutService::class)
            || ! Route::has('customer.orders.show')
        ) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Chức năng đặt hàng đang chờ hoàn tất tích hợp hệ thống.'
                );
        }

        $paymentMethod = (string) ($validated['payment_method'] ?? PaymentService::METHOD_COD);
        $voucherCode = isset($validated['voucher_code']) ? trim((string) $validated['voucher_code']) : null;
        $selectedSkuIds = $this->parseSkuIds($validated['selected_sku_ids'] ?? null);

        try {
            $checkoutService = app(CheckoutService::class);

            $order = $checkoutService->place(
                $userId,
                (int) $validated['address_id'],
                (string) $validated['idempotency_key'],
                $voucherCode,
                $paymentMethod,
                $selectedSkuIds,
            );
        } catch (CartException|InventoryException $exception) {
            throw ValidationException::withMessages([
                'cart' => $exception->getMessage(),
            ]);
        }

        if ($paymentMethod !== PaymentService::METHOD_COD && (int) $order->grand_total > 0) {
            try {
                $payment = app(PaymentService::class)->initiate(
                    $order,
                    $paymentMethod,
                    $userId,
                    $request->ip(),
                );

                return redirect()
                    ->route('customer.payments.gateway', $payment)
                    ->with('status', 'Đã tạo đơn hàng '.$order->order_code.'. Vui lòng hoàn tất bước thanh toán mô phỏng.');
            } catch (PaymentException $e) {
                return redirect()
                    ->route('customer.orders.show', $order)
                    ->with('error', $e->getMessage());
            }
        }

        return redirect()
            ->route('customer.orders.show', $order)
            ->with(
                'status',
                'Đặt hàng COD thành công! Mã đơn hàng: '
                .$order->order_code
            );
    }

    /**
     * Normalize optional SKU IDs list from query string or form/JSON body.
     *
     * @return array<int, int>|null
     */
    private function parseSkuIds(mixed $raw): ?array
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        $items = is_array($raw) ? $raw : explode(',', (string) $raw);
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $items),
            static fn (int $id): bool => $id > 0,
        )));

        return $ids === [] ? null : $ids;
    }
}
