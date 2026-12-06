@extends('layouts.app')

@section('title', 'Thông báo')

@section('content')
    <section class="card">
        <h1>Thông báo</h1>
        <p>{{ $unreadCount }} chưa đọc</p>
        @forelse ($notifications as $notification)
            <article>
                <h2>{{ $notification->data['title'] ?? 'Thông báo' }}</h2>
                <p>{{ $notification->data['message'] ?? $notification->data['body'] ?? '' }}</p>
                <p class="muted"><time datetime="{{ $notification->created_at->toISOString() }}">{{ $notification->created_at->format('d/m/Y H:i') }}</time></p>
                @unless ($notification->read_at)
                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                        @csrf
                        @method('PATCH')
                        <button>Đánh dấu đã đọc</button>
                    </form>
                @endunless
            </article>
            @unless ($loop->last)
                <hr>
            @endunless
        @empty
            <p>Bạn chưa có thông báo.</p>
        @endforelse
        {{ $notifications->links() }}
    </section>
@endsection
