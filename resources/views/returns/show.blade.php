@extends('layouts.app')

@section('title', 'Chi tiết trả hàng #' . $returnRequest->id . ' — BeautyPals')

@section('content')
    @php
        $statusLabel = \App\Enums\ReturnStatus::tryFrom($returnRequest->status)?->label() ?? $returnRequest->status;
    @endphp

    <section class="card card--wide" style="display: grid; gap: 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
            <div>
                <p style="margin: 0 0 0.45rem;">
                    <a href="{{ route($role.'.return-requests.index') }}">← Về danh sách yêu cầu</a>
                </p>
                <h1 style="margin: 0 0 0.35rem;">Yêu cầu trả hàng #{{ $returnRequest->id }}</h1>
                <p class="muted" style="margin: 0;">
                    Đơn cửa hàng #{{ $returnRequest->vendor_order_id }}
                    @if ($returnRequest->created_at)
                        · Tạo lúc {{ $returnRequest->created_at->format('d/m/Y H:i') }}
                    @endif
                </p>
            </div>
            <span class="bp-status bp-status--{{ $returnRequest->status }}">
                {{ $statusLabel }}
            </span>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.9rem; padding: 1rem 1.15rem; background: #faf6f3; border: 1px solid var(--line); border-radius: 12px;">
            <div>
                <div class="muted" style="font-size: 0.82rem; margin-bottom: 0.2rem;">Lý do trả hàng</div>
                <div style="font-weight: 600;">{{ $returnRequest->reason }}</div>
            </div>
            @if ($role === 'admin')
                <div>
                    <div class="muted" style="font-size: 0.82rem; margin-bottom: 0.2rem;">Khách hàng</div>
                    <div style="font-weight: 600;">{{ $returnRequest->customer->name }} ({{ $returnRequest->customer->email }})</div>
                </div>
                <div>
                    <div class="muted" style="font-size: 0.82rem; margin-bottom: 0.2rem;">Cửa hàng</div>
                    <div style="font-weight: 600;">{{ $returnRequest->vendorOrder->vendor->store_name }}</div>
                </div>
            @endif
            @if ($returnRequest->status === 'refunded')
                <div>
                    <div class="muted" style="font-size: 0.82rem; margin-bottom: 0.2rem;">Số tiền đã hoàn</div>
                    <div style="font-weight: 700; color: var(--ok); font-size: 1.1rem;">
                        {{ number_format($returnRequest->refund_amount, 0, ',', '.') }} ₫
                    </div>
                </div>
            @endif
        </div>

        <div>
            <h2 style="font-size: 1.1rem; margin: 0 0 0.65rem;">Sản phẩm yêu cầu trả</h2>
            <div class="bp-table-wrap">
                <table class="bp-table">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th>SKU</th>
                            <th>Số lượng trả</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($returnRequest->items as $item)
                            <tr>
                                <td><strong>{{ $item->orderItem->product_name }}</strong></td>
                                <td><code>{{ $item->orderItem->sku_code }}</code></td>
                                <td>{{ $item->qty }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($role === 'vendor' && $returnRequest->status === 'requested')
            <div style="padding-top: 0.5rem; border-top: 1px solid var(--line);">
                <h2 style="font-size: 1.05rem; margin: 0 0 0.75rem;">Xử lý yêu cầu</h2>
                <form method="POST" action="{{ route('vendor.return-requests.decide', $returnRequest) }}" style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    @csrf
                    <button name="approve" value="1">Duyệt</button>
                    <button name="approve" value="0" class="btn-ghost">Từ chối</button>
                </form>
            </div>
        @elseif ($role === 'vendor' && $returnRequest->status === 'approved')
            <div style="padding-top: 0.5rem; border-top: 1px solid var(--line);">
                <h2 style="font-size: 1.05rem; margin: 0 0 0.75rem;">Xác nhận nhận lại hàng</h2>
                <form method="POST" action="{{ route('vendor.return-requests.receive', $returnRequest) }}">
                    @csrf
                    <button>Xác nhận đã nhận hàng</button>
                </form>
            </div>
        @elseif ($role === 'vendor' && $returnRequest->status === 'received')
            <div style="padding-top: 0.75rem; border-top: 1px solid var(--line);">
                <form method="POST" action="{{ route('vendor.return-requests.inspect', $returnRequest) }}" data-return-form="inspection" data-success="{{ route('vendor.return-requests.show', $returnRequest) }}" style="display: grid; gap: 0.9rem;">
                    @csrf
                    <div>
                        <h2 style="font-size: 1.1rem; margin: 0 0 0.35rem;">Kiểm tra hàng trả</h2>
                        <p class="muted" style="margin: 0;">Nhập số lượng đủ điều kiện hoàn kho cho từng Batch gốc. Giữ số 0 cho hàng hỏng không nhập lại kho.</p>
                    </div>
                    @foreach ($returnRequest->items as $item)
                        <fieldset data-return-item="{{ $item->id }}" style="border: 1px solid var(--line); border-radius: 12px; padding: 1rem;">
                            <legend style="font-weight: 700; padding: 0 0.4rem;">{{ $item->orderItem->product_name }} · SL trả {{ $item->qty }}</legend>
                            @forelse ($item->orderItem->allocations->where('status', 'committed') as $allocation)
                                <label style="max-width: 340px;">Batch #{{ $allocation->batch_id }} · Đã xuất {{ $allocation->qty }}
                                    <input type="number" min="0" max="{{ min($allocation->qty, $item->qty) }}" value="0" required data-batch="{{ $allocation->batch_id }}">
                                </label>
                            @empty
                                <p class="muted" style="margin: 0;">Không có Batch gốc để nhập lại.</p>
                            @endforelse
                        </fieldset>
                    @endforeach
                    <p class="error" role="alert" tabindex="-1" data-return-error></p>
                    <div>
                        <button>Xác nhận kiểm tra</button>
                    </div>
                </form>
            </div>
            @push('scripts')
                <script src="{{ asset('js/return-forms.js') }}" defer></script>
            @endpush
        @endif

        @if ($role === 'admin')
            <div style="padding-top: 0.75rem; border-top: 1px solid var(--line); display: grid; gap: 0.9rem;">
                @if ($quote !== null)
                    <div style="padding: 1rem 1.15rem; background: #fff9f8; border: 1px solid var(--line); border-radius: 12px;">
                        <p style="margin: 0 0 0.75rem;">
                            Số tiền hoàn dự kiến:
                            <strong style="color: var(--accent-dark); font-size: 1.15rem;">{{ number_format($quote, 0, ',', '.') }} ₫</strong>
                        </p>
                        @if ($quote > 0)
                            <form method="POST" action="{{ route('admin.return-requests.refund.confirm', $returnRequest) }}" style="display: grid; gap: 0.75rem; max-width: 480px;">
                                @csrf
                                <div>
                                    <label for="refund-reference" style="margin-top: 0;">Mã tham chiếu giao dịch *</label>
                                    <input id="refund-reference" @error('reference') aria-invalid="true" aria-describedby="refund-reference-error" @enderror name="reference" required maxlength="100" value="{{ old('reference') }}" placeholder="VD: BANK-REF-20261206">
                                    @error('reference') <p class="error" id="refund-reference-error">{{ $message }}</p> @enderror
                                </div>
                                <label style="display: flex; align-items: center; gap: 0.5rem; margin: 0; font-weight: 500;">
                                    <input id="refund-transaction-verified" type="checkbox" @error('transaction_verified') aria-invalid="true" aria-describedby="refund-transaction-error" @enderror name="transaction_verified" value="1" required style="width: auto; margin: 0;">
                                    <span>Tôi đã đối chiếu giao dịch hoàn tiền thực tế *</span>
                                </label>
                                @error('transaction_verified') <p class="error" id="refund-transaction-error">{{ $message }}</p> @enderror
                                <div>
                                    <button>Ghi nhận hoàn tiền</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endif

                @foreach ($quoteErrors ?? [] as $messages)
                    @foreach ($messages as $message)
                        <p class="error" style="margin: 0;">{{ $message }}</p>
                    @endforeach
                @endforeach

                @if ($confirmation)
                    <div style="padding: 0.9rem 1.1rem; background: #e5f4eb; border: 1px solid #b7dfc8; border-radius: 12px; color: #236542;">
                        <div><strong>Mã tham chiếu:</strong> <code>{{ $confirmation->reference }}</code></div>
                        <div style="margin-top: 0.25rem; font-size: 0.9rem;">Xác nhận bởi tài khoản #{{ $confirmation->confirmed_by }} lúc {{ $confirmation->confirmed_at }}</div>
                    </div>
                @endif

                <div>
                    <h2 style="font-size: 1.05rem; margin: 0 0 0.5rem;">Nhật ký xử lý</h2>
                    @if ($logs->isEmpty())
                        <p class="muted" style="margin: 0;">Chưa có bản ghi.</p>
                    @else
                        <div class="bp-table-wrap">
                            <table class="bp-table">
                                <thead>
                                    <tr>
                                        <th>Hành động</th>
                                        <th>Tài khoản</th>
                                        <th>Thời điểm</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($logs as $log)
                                        <tr>
                                            <td><code>{{ $log->action }}</code></td>
                                            <td>Tài khoản #{{ $log->actor_id }}</td>
                                            <td>{{ $log->created_at }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
