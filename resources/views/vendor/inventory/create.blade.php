@extends('layouts.app')

@section('title', 'Nhập lô hàng mới — Tồn kho')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vendor-operations.css') }}">
@endpush

@section('content')
    <div class="operations-heading">
        <div>
            <p class="eyebrow">Quản lý tồn kho</p>
            <h1>Nhập lô hàng mới</h1>
            <p class="muted">Tạo lô mới có ngày sản xuất và hạn sử dụng để hệ thống tự động phân bổ theo FEFO.</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('vendor.inventory.index') }}">← Quay lại tồn kho</a>
    </div>

    <section class="operations-panel">
        @if ($skus->isEmpty())
            <p class="muted">Cửa hàng chưa có SKU nào. Vui lòng tạo sản phẩm và SKU trước khi nhập lô hàng.</p>
            <a class="btn" href="{{ route('vendor.products.create') }}">Tạo sản phẩm mới</a>
        @else
            <form method="POST" action="{{ route('vendor.inventory.store') }}" style="display: grid; gap: 1rem; max-width: 680px;">
                @csrf

                <div>
                    <label for="sku_id">Sản phẩm / SKU *</label>
                    <select id="sku_id" name="sku_id" required style="width: 100%; padding: 0.6rem 0.75rem; border: 1px solid var(--line); border-radius: 10px;">
                        <option value="">-- Chọn SKU --</option>
                        @foreach ($skus as $sku)
                            <option value="{{ $sku->id }}" @selected((int) old('sku_id') === $sku->id)>
                                {{ $sku->sku_code }} — {{ $sku->product->name }} ({{ $sku->variant_name ?: 'Mặc định' }})
                            </option>
                        @endforeach
                    </select>
                    @error('sku_id') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="batch_no">Mã lô hàng (Batch No) *</label>
                    <input
                        id="batch_no"
                        type="text"
                        name="batch_no"
                        value="{{ old('batch_no') }}"
                        maxlength="60"
                        placeholder="VD: LOT-2026-NEW-01"
                        required
                    >
                    @error('batch_no') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <div>
                        <label for="mfg_date">Ngày sản xuất (MFG) *</label>
                        <input
                            id="mfg_date"
                            type="date"
                            name="mfg_date"
                            value="{{ old('mfg_date', now('Asia/Ho_Chi_Minh')->toDateString()) }}"
                            required
                        >
                        @error('mfg_date') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="exp_date">Hạn sử dụng (EXP) *</label>
                        <input
                            id="exp_date"
                            type="date"
                            name="exp_date"
                            value="{{ old('exp_date', now('Asia/Ho_Chi_Minh')->addMonths(12)->toDateString()) }}"
                            required
                        >
                        @error('exp_date') <p class="error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="qty_received">Số lượng nhập kho *</label>
                    <input
                        id="qty_received"
                        type="number"
                        name="qty_received"
                        value="{{ old('qty_received', 50) }}"
                        min="1"
                        max="4294967295"
                        step="1"
                        required
                    >
                    @error('qty_received') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="reason">Ghi chú nhập kho (tùy chọn)</label>
                    <input
                        id="reason"
                        type="text"
                        name="reason"
                        value="{{ old('reason') }}"
                        maxlength="500"
                        placeholder="VD: Nhập lô mới từ nhà phân phối chính hãng"
                    >
                    @error('reason') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <button type="submit">Lưu lô hàng mới</button>
                    <a class="btn btn-ghost" href="{{ route('vendor.inventory.index') }}">Hủy</a>
                </div>
            </form>
        @endif
    </section>
@endsection

