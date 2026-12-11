<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $ordersBase = Order::query()->where('customer_id', $user->id);

        $orderCount = (clone $ordersBase)->count();
        $activeOrderCount = (clone $ordersBase)
            ->whereIn('status', ['pending', 'confirmed', 'processing', 'packed', 'shipped'])
            ->count();
        $totalSpent = (int) (clone $ordersBase)
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->sum('grand_total');

        $recentOrders = (clone $ordersBase)
            ->withCount('vendorOrders')
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $addressCount = $user->addresses()->count();
        $defaultAddress = $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->first();

        $returnRequestCount = $user->returnRequests()->count();
        $wishlistCount = $user->wishlistProducts()->count();

        return view('customer.dashboard', [
            'user' => $user,
            'orderCount' => $orderCount,
            'activeOrderCount' => $activeOrderCount,
            'totalSpent' => $totalSpent,
            'recentOrders' => $recentOrders,
            'addressCount' => $addressCount,
            'defaultAddress' => $defaultAddress,
            'returnRequestCount' => $returnRequestCount,
            'wishlistCount' => $wishlistCount,
        ]);
    }
}
