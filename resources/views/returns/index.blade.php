@extends('layouts.app')

@section('title', 'Yêu cầu trả hàng — BeautyPals')

@section('content')
    <section class="card card--wide">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem;">
            <div>
                <p class="eyebrow" style="margin: 0 0 0.25rem;">Hậu mãi &amp; Hoàn tiền</p>
                <h1 style="margin: 0 0 0.25rem;">Yêu cầu trả hàng</h1>
                <p class="muted" style="margin: 0;">Theo dõi trạng thái yêu cầu trả hàng, kiểm tra kho và xác nhận hoàn tiền.</p>
            </div>
            @if ($role === 'customer')
                <a class="btn btn-ghost" href="{{ route('customer.orders.index') }}">Xem đơn hàng để gửi yêu cầu mới</a>
            @endif
        </div>

        @if ($returns->isEmpty())
            <div style="text-align: center; padding: 2.5rem 1rem; border: 1px dashed var(--line); border-radius: 14px;">
                <p class="muted" style="margin: 0;">Chưa có yêu cầu trả hàng nào.</p>
            </div>
        @else
            <div class="bp-table-wrap">
                <table class="bp-table">
                    <thead>
                        <tr>
                            <th>Mã yêu cầu</th>
                            <th>Đơn cửa hàng</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($returns as $return)
                            @php
                                $statusValue = (string) ($return['status'] ?? '');
                                $statusLabel = \App\Enums\ReturnStatus::tryFrom($statusValue)?->label() ?? $statusValue;
                            @endphp
                            <tr>
                                <td><strong>#{{ $return['id'] }}</strong></td>
                                <td>Đơn cửa hàng #{{ $return['vendor_order_id'] }}</td>
                                <td>
                                    <span class="bp-status bp-status--{{ $statusValue }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td>
                                    <a class="btn btn-ghost" style="padding: 0.4rem 0.85rem; font-size: 0.86rem;" href="{{ route($role.'.return-requests.show', $return['id']) }}">
                                        Xem chi tiết
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @include('vendor.partials.pagination', ['paginator' => $returns])
    </section>
@endsection
