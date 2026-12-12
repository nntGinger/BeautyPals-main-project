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

            $legacyAddress = $this->legacyAddress($validated);

            Address::query()->create([
                'user_id' => $userId,
                'receiver' => $validated['receiver'],
                'phone' => $validated['phone'],
                'line' => $validated['line'],
                'ward' => $validated['ward'],
                'district' => filled($validated['district'] ?? null) ? trim((string) $validated['district']) : null,
                'city' => $validated['city'],
                'pre_merger_address' => $legacyAddress,
                'legacy_address' => $legacyAddress,
                'is_default' => $makeDefault,
            ]);
        }, 3);

        if ($request->input('redirect_to') === 'checkout') {
            $skuIds = array_values(array_unique(array_filter(
                array_map('intval', (array) $request->input('sku_ids', [])),
                static fn (int $id): bool => $id > 0,
            )));

            return to_route('customer.checkout.index', $skuIds !== [] ? ['sku_ids' => $skuIds] : [])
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

            $legacyAddress = $this->legacyAddress($validated);

            $locked->fill([
                'receiver' => $validated['receiver'],
                'phone' => $validated['phone'],
                'line' => $validated['line'],
                'ward' => $validated['ward'],
                'district' => filled($validated['district'] ?? null) ? trim((string) $validated['district']) : null,
                'city' => $validated['city'],
                'pre_merger_address' => $legacyAddress,
                'legacy_address' => $legacyAddress,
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
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'pre_merger_address' => ['nullable', 'string', 'max:255'],
            'legacy_address' => ['nullable', 'string', 'max:255'],
            'is_default' => ['sometimes', 'boolean'],
        ], [
            'receiver.required' => 'Vui lòng nhập tên người nhận.',
            'phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'line.required' => 'Vui lòng nhập số nhà, tên đường (địa chỉ mới).',
            'ward.required' => 'Vui lòng nhập phường / xã (địa chỉ mới).',
            'city.required' => 'Vui lòng nhập tỉnh / thành phố (địa chỉ mới).',
            'pre_merger_address.max' => 'Địa chỉ trước khi sáp nhập tối đa 255 ký tự.',
            'legacy_address.max' => 'Địa chỉ trước khi sáp nhập tối đa 255 ký tự.',
        ]);
    }

    /**
     * @param array<string, mixed> $validated
     */
    private function legacyAddress(array $validated): ?string
    {
        foreach (['legacy_address', 'pre_merger_address'] as $field) {
            if (filled($validated[$field] ?? null)) {
                return trim((string) $validated[$field]);
            }
        }

        return null;
    }
}
