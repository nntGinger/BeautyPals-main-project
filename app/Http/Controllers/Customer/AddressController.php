<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Address::class);

        $addresses = Address::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        return view('customer.addresses.index', compact('addresses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Address::class);

        $validated = $this->validateAddress($request);
        $userId = (int) $request->user()->id;

        DB::transaction(function () use ($userId, $validated, $request): void {
            $hasExisting = Address::query()
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->exists();

            $makeDefault = ! $hasExisting || $request->boolean('is_default');

            if ($makeDefault) {
                Address::query()
                    ->where('user_id', $userId)
                    ->where('is_default', true)
                    ->update([
                        'is_default' => false,
                        'default_user_id' => null,
                    ]);
            }

            Address::query()->create([
                'user_id' => $userId,
                'receiver' => $validated['receiver'],
                'phone' => $validated['phone'],
                'line' => $validated['line'],
                'ward' => $validated['ward'],
                'district' => $validated['district'],
                'city' => $validated['city'],
                'is_default' => $makeDefault,
            ]);
        }, 3);

        if ($request->input('redirect_to') === 'checkout') {
            return to_route('customer.checkout.index', $request->only(['cart_selection', 'item_ids', 'buy_now_sku', 'buy_now_qty']))
                ->with('status', 'Đã thêm địa chỉ giao hàng.');
        }

        return to_route('customer.addresses.index')
            ->with('status', 'Đã thêm địa chỉ giao hàng mới.');
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $validated = $this->validateAddress($request);
        $userId = (int) $address->user_id;

        DB::transaction(function () use ($address, $userId, $validated, $request): void {
            $locked = Address::query()->lockForUpdate()->findOrFail($address->id);
            $wantsDefault = $request->boolean('is_default');

            if ($wantsDefault && ! $locked->is_default) {
                Address::query()
                    ->where('user_id', $userId)
                    ->where('id', '!=', $locked->id)
                    ->where('is_default', true)
                    ->update([
                        'is_default' => false,
                        'default_user_id' => null,
                    ]);
            }

            $locked->fill([
                'receiver' => $validated['receiver'],
                'phone' => $validated['phone'],
                'line' => $validated['line'],
                'ward' => $validated['ward'],
                'district' => $validated['district'],
                'city' => $validated['city'],
                'is_default' => $wantsDefault ? true : $locked->is_default,
            ]);
            $locked->save();
        }, 3);

        return to_route('customer.addresses.index')
            ->with('status', 'Đã cập nhật địa chỉ giao hàng.');
    }

    public function setDefault(Address $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $userId = (int) $address->user_id;

        DB::transaction(function () use ($address, $userId): void {
            Address::query()
                ->where('user_id', $userId)
                ->where('id', '!=', $address->id)
                ->where('is_default', true)
                ->update([
                    'is_default' => false,
                    'default_user_id' => null,
                ]);

            $locked = Address::query()->lockForUpdate()->findOrFail($address->id);
            $locked->is_default = true;
            $locked->save();
        }, 3);

        return to_route('customer.addresses.index')
            ->with('status', 'Đã đặt làm địa chỉ mặc định.');
    }

    public function destroy(Address $address): RedirectResponse
    {
        $this->authorize('delete', $address);

        $userId = (int) $address->user_id;

        DB::transaction(function () use ($address, $userId): void {
            $locked = Address::query()->lockForUpdate()->findOrFail($address->id);
            $wasDefault = (bool) $locked->is_default;
            $locked->delete();

            if ($wasDefault) {
                $replacement = Address::query()
                    ->where('user_id', $userId)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($replacement !== null) {
                    $replacement->is_default = true;
                    $replacement->save();
                }
            }
        }, 3);

        return to_route('customer.addresses.index')
            ->with('status', 'Đã xóa địa chỉ giao hàng.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'receiver' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'line' => ['required', 'string', 'max:255'],
            'ward' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'is_default' => ['sometimes', 'boolean'],
        ], [
            'receiver.required' => 'Vui lòng nhập tên người nhận.',
            'phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'line.required' => 'Vui lòng nhập số nhà, tên đường.',
            'ward.required' => 'Vui lòng nhập phường / xã.',
            'district.required' => 'Vui lòng nhập quận / huyện.',
            'city.required' => 'Vui lòng nhập tỉnh / thành phố.',
        ]);
    }
}
