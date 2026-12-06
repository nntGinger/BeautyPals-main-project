@extends('layouts.app')

@section('title', 'Yêu cầu trả hàng')

@section('content')
    <section class="card">
        <h1>Yêu cầu trả hàng</h1>
        @if ($role === 'customer')
            <p><a href="{{ route('customer.orders.index') }}">Xem đơn hàng để gửi yêu cầu mới</a></p>
        @endif
        <ul>
            @forelse ($returns as $return)
                <li>
                    <a href="{{ route($role.'.return-requests.show', $return['id']) }}">
                        Yêu cầu #{{ $return['id'] }} · Đơn cửa hàng #{{ $return['vendor_order_id'] }}
                    </a>
                    — {{ \App\Enums\ReturnStatus::tryFrom($return['status'])?->label() ?? $return['status'] }}
                </li>
            @empty
                <li>Chưa có yêu cầu trả hàng.</li>
            @endforelse
        </ul>
        {{ $returns->links() }}
    </section>
@endsection
