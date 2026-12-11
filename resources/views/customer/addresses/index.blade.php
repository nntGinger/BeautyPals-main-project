@extends('layouts.app')

@section('title', 'Sổ địa chỉ giao hàng — BeautyPals')

@push('styles')
<style>
    .bp-addr {
        display: grid;
        gap: 1.5rem;
    }

    .bp-addr__header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .bp-addr__grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 0.85rem;
    }

    .bp-addr__grid label {
        display: block;
        font-size: 0.88rem;
        font-weight: 600;
        margin-bottom: 0.3rem;
    }

    .bp-addr__grid input[type="text"] {
        width: 100%;
        padding: 0.6rem 0.75rem;
        border: 1px solid var(--line);
        border-radius: 10px;
        font: inherit;
    }

    .bp-addr__full {
        grid-column: 1 / -1;
    }

    .bp-addr__note {
        margin: 0 0 1rem;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        background: #fdf3f5;
        border: 1px solid #f2d5da;
        color: var(--ink);
        font-size: 0.86rem;
        line-height: 1.55;
    }

    .bp-addr__note strong {
        color: var(--accent-dark);
    }

    .bp-addr__pre-merger {
        margin-top: 0.25rem;
        font-size: 0.84rem;
        color: var(--muted);
    }

    .bp-addr__list {
        display: grid;
        gap: 1rem;
    }

    .bp-addr__item {
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 1.1rem 1.25rem;
        background: #fff;
        display: grid;
        gap: 0.75rem;
    }

    .bp-addr__item-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .bp-addr__badge {
        display: inline-block;
        padding: 0.2rem 0.65rem;
        border-radius: 999px;
        background: #fbe7eb;
        color: var(--accent-dark);
        font-size: 0.78rem;
        font-weight: 700;
        margin-left: 0.4rem;
    }

    .bp-addr__actions {
        display: flex;
        gap: 0.6rem;
        flex-wrap: wrap;
        align-items: center;
    }
</style>
@endpush

@section('content')
<div class="bp-addr">
    <div class="bp-addr__header">
        <div>
            <p class="eyebrow">Tài khoản khách hàng</p>
            <h1 style="margin: 0.2rem 0 0.35rem;">Sổ địa chỉ giao hàng</h1>
            <p class="muted" style="margin: 0;">Quản lý địa chỉ nhận hàng cho các đơn đặt hàng trên BeautyPals.</p>
        </div>
        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            <a class="btn btn-ghost" href="{{ route('customer.cart.index') }}">Giỏ hàng</a>
            <a class="btn btn-ghost" href="{{ route('customer.dashboard') }}">← Khu vực của tôi</a>
        </div>
    </div>

    <section class="card">
        <h2 style="margin-top: 0; margin-bottom: 0.75rem;">Thêm địa chỉ mới</h2>
        <p class="bp-addr__note">
            <strong>Địa chỉ mới:</strong> Vui lòng nhập theo đơn vị hành chính mới sau sáp nhập (Số nhà/tên đường, Phường/Xã, Tỉnh/Thành phố). Nếu cần hỗ trợ định vị giao hàng, bạn có thể ghi thêm địa chỉ trước khi sáp nhập ở ô bên dưới.
        </p>
        <form method="POST" action="{{ route('customer.addresses.store') }}" data-once>
            @csrf
            <div class="bp-addr__grid">
                <div>
                    <label for="addr-receiver">Người nhận *</label>
                    <input id="addr-receiver" type="text" name="receiver" value="{{ old('receiver', auth()->user()->name) }}" maxlength="120" required>
                </div>
                <div>
                    <label for="addr-phone">Số điện thoại *</label>
                    <input id="addr-phone" type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}" maxlength="20" required>
                </div>
                <div>
                    <label for="addr-line">Số nhà, tên đường (địa chỉ mới) *</label>
                    <input id="addr-line" type="text" name="line" value="{{ old('line') }}" maxlength="255" placeholder="VD: 123 Nguyễn Huệ" required>
                </div>
                <div>
                    <label for="addr-ward">Phường / Xã (địa chỉ mới) *</label>
                    <input id="addr-ward" type="text" name="ward" value="{{ old('ward') }}" maxlength="100" placeholder="VD: Phường Sài Gòn" required>
                </div>
                <div>
                    <label for="addr-city">Tỉnh / Thành phố (địa chỉ mới) *</label>
                    <input id="addr-city" type="text" name="city" value="{{ old('city') }}" maxlength="100" placeholder="VD: TP. Hồ Chí Minh" required>
                </div>
                <div class="bp-addr__full">
                    <label for="addr-pre-merger">Địa chỉ trước khi sáp nhập (không bắt buộc)</label>
                    <input id="addr-pre-merger" type="text" name="pre_merger_address" value="{{ old('pre_merger_address') }}" maxlength="255" placeholder="VD: 123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh">
                </div>
            </div>

            <div style="margin-top: 1rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                <label style="display: flex; align-items: center; gap: 0.5rem; margin: 0; font-weight: 400;">
                    <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $addresses->isEmpty())) style="width: auto; margin: 0;">
                    <span>Đặt làm địa chỉ mặc định</span>
                </label>
                <button type="submit">Lưu địa chỉ</button>
            </div>
        </form>
    </section>

    <section class="card">
        <h2 style="margin-top: 0;">Địa chỉ đã lưu ({{ $addresses->count() }})</h2>
        @if ($addresses->isEmpty())
            <p class="muted" style="margin-bottom: 0;">Bạn chưa có địa chỉ giao hàng nào. Hãy thêm địa chỉ ở biểu mẫu phía trên để tiến hành đặt hàng.</p>
        @else
            <div class="bp-addr__list">
                @foreach ($addresses as $address)
                    <article class="bp-addr__item">
                        <div class="bp-addr__item-head">
                            <div>
                                <strong>{{ $address->receiver }}</strong>
                                @if ($address->is_default)
                                    <span class="bp-addr__badge">Mặc định</span>
                                @endif
                                <div class="muted" style="margin-top: 0.25rem;">{{ $address->phone }}</div>
                                <div style="margin-top: 0.25rem;">
                                    {{ $address->formattedAddress() }}
                                </div>
                                @if (filled($address->pre_merger_address))
                                    <div class="bp-addr__pre-merger">
                                        Địa chỉ trước khi sáp nhập: {{ $address->pre_merger_address }}
                                    </div>
                                @endif
                            </div>

                            <div class="bp-addr__actions">
                                @unless ($address->is_default)
                                    <form method="POST" action="{{ route('customer.addresses.default', $address) }}">
                                        @csrf
                                        <button type="submit" class="btn-ghost">Đặt mặc định</button>
                                    </form>
                                @endunless

                                <form method="POST" action="{{ route('customer.addresses.destroy', $address) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost" style="color: var(--danger); border-color: #f3c4c0;" onclick="return confirm('Xóa địa chỉ giao hàng này?')">
                                        Xóa
                                    </button>
                                </form>
                            </div>
                        </div>

                        <details>
                            <summary style="cursor: pointer; font-size: 0.9rem; color: var(--accent-dark); font-weight: 600;">
                                Chỉnh sửa địa chỉ
                            </summary>
                            <form method="POST" action="{{ route('customer.addresses.update', $address) }}" style="margin-top: 0.9rem;">
                                @csrf
                                @method('PUT')
                                <p class="bp-addr__note" style="margin-bottom: 0.85rem;">
                                    <strong>Địa chỉ mới:</strong> Cập nhật theo Phường/Xã và Tỉnh/Thành phố mới sau sáp nhập.
                                </p>
                                <div class="bp-addr__grid">
                                    <div>
                                        <label for="edit-receiver-{{ $address->id }}">Người nhận *</label>
                                        <input id="edit-receiver-{{ $address->id }}" type="text" name="receiver" value="{{ $address->receiver }}" maxlength="120" required>
                                    </div>
                                    <div>
                                        <label for="edit-phone-{{ $address->id }}">Số điện thoại *</label>
                                        <input id="edit-phone-{{ $address->id }}" type="text" name="phone" value="{{ $address->phone }}" maxlength="20" required>
                                    </div>
                                    <div>
                                        <label for="edit-line-{{ $address->id }}">Số nhà, tên đường (địa chỉ mới) *</label>
                                        <input id="edit-line-{{ $address->id }}" type="text" name="line" value="{{ $address->line }}" maxlength="255" required>
                                    </div>
                                    <div>
                                        <label for="edit-ward-{{ $address->id }}">Phường / Xã (địa chỉ mới) *</label>
                                        <input id="edit-ward-{{ $address->id }}" type="text" name="ward" value="{{ $address->ward }}" maxlength="100" required>
                                    </div>
                                    <div>
                                        <label for="edit-city-{{ $address->id }}">Tỉnh / Thành phố (địa chỉ mới) *</label>
                                        <input id="edit-city-{{ $address->id }}" type="text" name="city" value="{{ $address->city }}" maxlength="100" required>
                                    </div>
                                    <div class="bp-addr__full">
                                        <label for="edit-pre-merger-{{ $address->id }}">Địa chỉ trước khi sáp nhập (không bắt buộc)</label>
                                        <input id="edit-pre-merger-{{ $address->id }}" type="text" name="pre_merger_address" value="{{ $address->pre_merger_address }}" maxlength="255" placeholder="VD: 123 Nguyễn Huệ, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh">
                                    </div>
                                </div>
                                <div style="margin-top: 0.85rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                                    <label style="display: flex; align-items: center; gap: 0.5rem; margin: 0; font-weight: 400;">
                                        <input type="checkbox" name="is_default" value="1" @checked($address->is_default) style="width: auto; margin: 0;">
                                        <span>Đặt làm mặc định</span>
                                    </label>
                                    <button type="submit">Cập nhật</button>
                                </div>
                            </form>
                        </details>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection

