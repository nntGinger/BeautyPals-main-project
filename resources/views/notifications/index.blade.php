@extends('layouts.app')

@section('title', 'Thông báo — BeautyPals')

@section('content')
    <section class="card card--wide">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem;">
            <div>
                <p class="eyebrow" style="margin: 0 0 0.25rem;">Cập nhật hệ thống</p>
                <h1 style="margin: 0;">Thông báo</h1>
            </div>
            <span class="bp-status {{ $unreadCount > 0 ? 'bp-status--requested' : 'bp-status--refunded' }}">
                {{ $unreadCount }} chưa đọc
            </span>
        </div>

        @if ($notifications->isEmpty())
            <div style="text-align: center; padding: 2.5rem 1rem; border: 1px dashed var(--line); border-radius: 14px;">
                <p class="muted" style="margin: 0;">Bạn chưa có thông báo.</p>
            </div>
        @else
            <div style="display: grid; gap: 0.85rem;">
                @foreach ($notifications as $notification)
                    @php
                        $isUnread = $notification->read_at === null;
                    @endphp
                    <article style="padding: 1rem 1.2rem; border-radius: 14px; border: 1px solid {{ $isUnread ? '#e7bac0' : 'var(--line)' }}; background: {{ $isUnread ? '#fff9fa' : '#fff' }}; display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
                        <div style="min-width: 0; flex: 1;">
                            <div style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap; margin-bottom: 0.35rem;">
                                <h2 style="margin: 0; font-size: 1.02rem; color: var(--ink);">
                                    {{ $notification->data['title'] ?? 'Thông báo' }}
                                </h2>
                                <span class="bp-status {{ $isUnread ? 'bp-status--requested' : '' }}" style="font-size: 0.72rem; padding: 0.18rem 0.55rem;">
                                    {{ $isUnread ? 'Chưa đọc' : 'Đã đọc' }}
                                </span>
                            </div>
                            <p style="margin: 0 0 0.45rem; line-height: 1.55; color: var(--ink);">
                                {{ $notification->data['message'] ?? $notification->data['body'] ?? '' }}
                            </p>
                            <p class="muted" style="margin: 0; font-size: 0.82rem;">
                                <time datetime="{{ $notification->created_at->toISOString() }}">{{ $notification->created_at->format('d/m/Y H:i') }}</time>
                            </p>
                        </div>

                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}" style="margin: 0;">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-ghost" style="padding: 0.45rem 0.9rem; font-size: 0.85rem;">
                                    Đánh dấu đã đọc
                                </button>
                            </form>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif

        @include('vendor.partials.pagination', ['paginator' => $notifications])
    </section>
@endsection
