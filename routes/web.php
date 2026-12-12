<?php

use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\IngredientController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductModerationController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SettlementController as AdminSettlementController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VendorController as AdminVendorController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Catalog\CatalogController;
use App\Http\Controllers\Catalog\SearchSuggestController;
use App\Http\Controllers\Catalog\StoreController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\PaymentSimulatorController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Customer\ReturnRequestController;
use App\Http\Controllers\Customer\ReviewController as CustomerReviewController;
use App\Http\Controllers\Customer\WishlistController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IngredientLookupController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Vendor\DashboardController as VendorDashboardController;
use App\Http\Controllers\Vendor\InventoryController;
use App\Http\Controllers\Vendor\OrderController as VendorOrderController;
use App\Http\Controllers\Vendor\PendingController as VendorPendingController;
use App\Http\Controllers\Vendor\ProductController;
use App\Http\Controllers\Vendor\RegistrationController as VendorRegistrationController;
use App\Http\Controllers\Vendor\ReturnRequestController as VendorReturnRequestController;
use App\Http\Controllers\Vendor\SettlementController as VendorSettlementController;
use App\Http\Controllers\Vendor\SubmitProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('/products', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/products/{product:slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/stores/{vendor}', [StoreController::class, 'show'])->whereNumber('vendor')->name('stores.show');
Route::get('/search/suggest', SearchSuggestController::class)
    ->middleware('throttle:60,1')
    ->name('search.suggest');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetController::class, 'requestLink'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:6,1,password-link')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:10,1,password-reset')->name('password.update');
    Route::get('/reset-password/legacy/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset.legacy');
    Route::post('/reset-password/store', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')->name('password.store');

    // A-12: Vendor registration (new user + vendor in one step, guest only)
    Route::get('/vendor/register', [VendorRegistrationController::class, 'create'])->name('vendor.register.form');
    Route::post('/vendor/register', [VendorRegistrationController::class, 'store'])->name('vendor.register.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
    Route::patch('/{notification}/read', [NotificationController::class, 'markRead'])
        ->whereNumber('notification')->name('read');
});

Route::get('/ingredients/lookup', IngredientLookupController::class)
    ->middleware(['auth', 'role:admin,vendor'])->name('ingredients.lookup');

Route::post('/payments/callback', PaymentCallbackController::class)
    ->middleware('throttle:60,1')
    ->name('payments.callback');

Route::middleware(['auth', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {
        Route::get('/', CustomerDashboardController::class)->name('dashboard');
        Route::get('/dashboard', CustomerDashboardController::class);
        Route::get('/profile', CustomerDashboardController::class)->name('profile.show');
        Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile/password', [ProfileController::class, 'updateDashboardPassword'])->name('profile.password');
        Route::put('/password', [ProfileController::class, 'updatePassword'])
            ->middleware('throttle:10,1,customer-password')->name('password.update');

        // Customer Shipping Addresses
        Route::get('/addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::put('/addresses/{address}', [AddressController::class, 'update'])->whereNumber('address')->name('addresses.update');
        Route::post('/addresses/{address}/default', [AddressController::class, 'setDefault'])->whereNumber('address')->name('addresses.default');
        Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('addresses.destroy');

        // S3-12: Customer Cart
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('/cart/items', [CartController::class, 'store'])->name('cart.store');
        Route::put('/cart/items/{skuId}', [CartController::class, 'update'])->whereNumber('skuId')->name('cart.update');
        Route::delete('/cart/items/{skuId}', [CartController::class, 'destroy'])->whereNumber('skuId')->name('cart.destroy');

        // S3-12: Checkout (COD + Simulated Online + Voucher)
        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout/voucher-preview', [CheckoutController::class, 'previewVoucher'])->name('checkout.voucher-preview');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        // S3-13: Customer Orders
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
        Route::post('/order-items/{orderItem}/review', [CustomerReviewController::class, 'store'])
            ->whereNumber('orderItem')->name('order-items.review.store');
        Route::get('/order-items/{orderItem}/review', [CustomerReviewController::class, 'create'])
            ->whereNumber('orderItem')->name('reviews.create');
        Route::post('/order-items/{orderItem}/reviews', [CustomerReviewController::class, 'store'])
            ->whereNumber('orderItem')->name('reviews.store');

        // Wishlist
        Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])
            ->whereNumber('product')->name('wishlist.toggle');
        Route::put('/wishlist/{product}', [WishlistController::class, 'store'])
            ->whereNumber('product')->name('wishlist.store');
        Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])
            ->whereNumber('product')->name('wishlist.destroy');

        Route::post('/vendor-orders/{vendorOrder}/return-requests', [ReturnRequestController::class, 'store'])
            ->whereNumber('vendorOrder')->name('return-requests.store');
        Route::get('/return-requests', [ReturnRequestController::class, 'index'])->name('return-requests.index');
        Route::get('/return-requests/{returnRequest}', [ReturnRequestController::class, 'show'])
            ->whereNumber('returnRequest')->name('return-requests.show');

        // S3-01: Simulated Payment Gateway
        Route::get('/payments/simulator', [PaymentSimulatorController::class, 'index'])->name('payments.simulator');
        Route::post('/payments/orders/{order}/initiate', [PaymentSimulatorController::class, 'initiate'])
            ->whereNumber('order')->name('payments.initiate');
        Route::get('/payments/{payment}/gateway', [PaymentSimulatorController::class, 'gateway'])
            ->whereNumber('payment')->name('payments.gateway');
        Route::post('/payments/{payment}/simulate', [PaymentSimulatorController::class, 'simulate'])
            ->whereNumber('payment')->name('payments.simulate');
    });

Route::middleware(['auth', 'role:vendor'])->group(function () {
    Route::get('/vendor/pending', VendorPendingController::class)->name('vendor.pending');
    // A-12: Vendor self-resubmit after rejection
    Route::post('/vendor/resubmit', [VendorRegistrationController::class, 'resubmit'])->name('vendor.resubmit');
});

Route::middleware(['auth', 'role:vendor', 'vendor.approved'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/', VendorDashboardController::class)->name('dashboard');
    Route::get('/dashboard', VendorDashboardController::class);
    Route::get('/orders', [VendorOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{vendorOrder}', [VendorOrderController::class, 'show'])->whereNumber('vendorOrder')->name('orders.show');
    Route::post('/orders/{vendorOrder}/transition', [VendorOrderController::class, 'transition'])->whereNumber('vendorOrder')->name('orders.transition');
    Route::get('/return-requests', [VendorReturnRequestController::class, 'index'])->name('return-requests.index');
    Route::prefix('return-requests/{returnRequest}')->where(['returnRequest' => '[0-9]+'])->name('return-requests.')->group(function () {
        Route::get('/', [VendorReturnRequestController::class, 'show'])->name('show');
        Route::post('/decision', [VendorReturnRequestController::class, 'decide'])->name('decide');
        Route::post('/receive', [VendorReturnRequestController::class, 'receive'])->name('receive');
        Route::post('/inspect', [VendorReturnRequestController::class, 'inspect'])->name('inspect');
    });
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('/inventory/{batch}', [InventoryController::class, 'show'])->whereNumber('batch')->name('inventory.show');
    Route::post('/inventory/{batch}/adjust', [InventoryController::class, 'adjust'])->whereNumber('batch')->name('inventory.adjust');
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->whereNumber('product')->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->whereNumber('product')->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->whereNumber('product')->name('products.destroy');
    Route::post('/products/{product}/submit', SubmitProductController::class)->whereNumber('product')->name('products.submit');
    Route::get('/products/{product}', [ProductController::class, 'show'])->whereNumber('product')->name('products.show');

    // S4-11: Vendor settlements
    Route::get('/settlements', [VendorSettlementController::class, 'index'])->name('settlements.index');
    Route::get('/settlements/{settlement}', [VendorSettlementController::class, 'show'])->whereNumber('settlement')->name('settlements.show');
    Route::get('/settlements/{settlement}/export', [VendorSettlementController::class, 'export'])->whereNumber('settlement')->name('settlements.export');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/dashboard', AdminDashboardController::class);

    Route::get('/return-requests', [RefundController::class, 'index'])->name('return-requests.index');
    Route::get('/return-requests/{returnRequest}', [RefundController::class, 'show'])
        ->whereNumber('returnRequest')->name('return-requests.show');
    Route::post('/return-requests/{returnRequest}/refund', [RefundController::class, 'confirm'])
        ->whereNumber('returnRequest')->name('return-requests.refund.confirm');
    Route::resource('ingredients', IngredientController::class)->except('show');
    Route::get('/products', [ProductModerationController::class, 'index'])->name('products.index');
    Route::get('/products/{product}', [ProductModerationController::class, 'show'])->whereNumber('product')->name('products.show');
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::post('/reviews/{review}/toggle', [AdminReviewController::class, 'toggle'])
        ->whereNumber('review')->name('reviews.toggle');
    foreach (['approve', 'reject', 'hide', 'restore'] as $decision) {
        Route::post('/products/{product}/'.$decision, [ProductModerationController::class, 'decide'])
            ->whereNumber('product')->defaults('decision', $decision)->name('products.'.$decision);
    }

    // A-12: Vendor management
    Route::prefix('vendors')->name('vendors.')->group(function () {
        Route::get('/', [AdminVendorController::class, 'index'])->name('index');
        Route::get('/{vendor}', [AdminVendorController::class, 'show'])->name('show');
        Route::post('/{vendor}/status', [AdminVendorController::class, 'updateStatus'])->name('status');
        Route::get('/{vendor}/license', [AdminVendorController::class, 'downloadLicense'])->name('license');
    });

    // S4-02: Platform order monitoring & user lock/unlock
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{vendorOrder}', [AdminOrderController::class, 'show'])->whereNumber('vendorOrder')->name('orders.show');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])
        ->whereNumber('user')->name('users.toggle-status');

    // S4-11: Settlements & Audit Log lookup
    Route::get('/settlements', [AdminSettlementController::class, 'index'])->name('settlements.index');
    Route::post('/settlements/generate', [AdminSettlementController::class, 'generate'])->name('settlements.generate');
    Route::get('/settlements/{settlement}', [AdminSettlementController::class, 'show'])
        ->whereNumber('settlement')->name('settlements.show');
    Route::post('/settlements/{settlement}/pay', [AdminSettlementController::class, 'markPaid'])
        ->whereNumber('settlement')->name('settlements.pay');
    Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');
});

// A-18 / UC04 public catalog API
require __DIR__.'/uc04_catalog.php';
