@extends('layouts.app')

@section('title', 'Chi tiết trả hàng')

@section('content')
    <section class="card">
        <p><a href="{{ route($role.'.return-requests.index') }}">Về danh sách yêu cầu</a></p>
        <h1>Yêu cầu trả hàng #{{ $returnRequest->id }}</h1>
        <p>Trạng thái: {{ \App\Enums\ReturnStatus::tryFrom($returnRequest->status)?->label() ?? $returnRequest->status }}</p>
        <p>Lý do: {{ $returnRequest->reason }}</p>
        @if ($role === 'admin')
            <p>Khách hàng: {{ $returnRequest->customer->name }} ({{ $returnRequest->customer->email }})</p>
            <p>Cửa hàng: {{ $returnRequest->vendorOrder->vendor->store_name }}</p>
        @endif
        <ul>
            @foreach ($returnRequest->items as $item)
                <li>{{ $item->orderItem->product_name }} · {{ $item->orderItem->sku_code }} · SL {{ $item->qty }}</li>
            @endforeach
        </ul>
        @if ($returnRequest->status === 'refunded')
            <p>Số tiền đã hoàn: {{ number_format($returnRequest->refund_amount, 0, ',', '.') }} ₫</p>
        @endif
        @if ($errors->any())
            <ul class="flash-error">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @if ($role === 'vendor' && $returnRequest->status === 'requested')
            <form method="POST" action="{{ route('vendor.return-requests.decide', $returnRequest) }}">
                @csrf
                <button name="approve" value="1">Duyệt</button>
                <button name="approve" value="0" class="btn-ghost">Từ chối</button>
            </form>
        @elseif ($role === 'vendor' && $returnRequest->status === 'approved')
            <form method="POST" action="{{ route('vendor.return-requests.receive', $returnRequest) }}">
                @csrf
                <button>Xác nhận đã nhận hàng</button>
            </form>
        @elseif ($role === 'vendor' && $returnRequest->status === 'received')
            <form method="POST" action="{{ route('vendor.return-requests.inspect', $returnRequest) }}" data-return-form="inspection" data-success="{{ route('vendor.return-requests.show', $returnRequest) }}">
                @csrf
                <h2>Kiểm tra hàng trả</h2>
                <p>Nhập số lượng đủ điều kiện cho từng Batch gốc. Giữ số 0 cho hàng không nhập lại kho.</p>
                @foreach ($returnRequest->items as $item)
                    <fieldset data-return-item="{{ $item->id }}">
                        <legend>{{ $item->orderItem->product_name }} · SL trả {{ $item->qty }}</legend>
                        @forelse ($item->orderItem->allocations->where('status', 'committed') as $allocation)
                            <label>Batch #{{ $allocation->batch_id }} · Đã xuất {{ $allocation->qty }}
                                <input type="number" min="0" max="{{ min($allocation->qty, $item->qty) }}" value="0" required data-batch="{{ $allocation->batch_id }}">
                            </label>
                        @empty
                            <p>Không có Batch gốc để nhập lại.</p>
                        @endforelse
                    </fieldset>
                @endforeach
                <p class="error" role="alert" data-return-error></p>
                <button>Xác nhận kiểm tra</button>
            </form>
            @push('scripts')
                <script src="{{ asset('js/return-forms.js') }}" defer></script>
            @endpush
        @endif
        @if ($role === 'admin')
            @if ($quote !== null)
                <p>Số tiền hoàn dự kiến: {{ number_format($quote, 0, ',', '.') }} ₫</p>
                @if ($quote > 0)
                    <form method="POST" action="{{ route('admin.return-requests.refund.confirm', $returnRequest) }}">
                        @csrf
                        <label for="refund-reference">Mã tham chiếu giao dịch</label>
                        <input id="refund-reference" name="reference" required maxlength="100" value="{{ old('reference') }}">
                        <label>
                            <input type="checkbox" name="transaction_verified" value="1" required style="width: auto">
                            Tôi đã đối chiếu giao dịch hoàn tiền thực tế.
                        </label>
                        <button>Ghi nhận hoàn tiền</button>
                    </form>
                @endif
            @endif
            @foreach ($quoteErrors ?? [] as $messages)
                @foreach ($messages as $message)
                    <p class="error">{{ $message }}</p>
                @endforeach
            @endforeach
            @if ($confirmation)
                <p>Mã tham chiếu: {{ $confirmation->reference }}</p>
                <p>Xác nhận bởi tài khoản #{{ $confirmation->confirmed_by }} lúc {{ $confirmation->confirmed_at }}</p>
            @endif
            <h2>Nhật ký xử lý</h2>
            <ul>
                @forelse ($logs as $log)
                    <li>{{ $log->action }} · Tài khoản #{{ $log->actor_id }} · {{ $log->created_at }}</li>
                @empty
                    <li>Chưa có bản ghi.</li>
                @endforelse
            </ul>
        @endif
    </section>
@endsection
