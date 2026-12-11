@props(['productId', 'productName', 'saved' => false])

<form method="POST" action="{{ route('customer.wishlist.store', $productId) }}" class="wishlist-form" data-wishlist-form>
    @csrf
    @method($saved ? 'DELETE' : 'PUT')
    <button type="submit" class="btn btn-ghost wishlist-button" aria-label="Yêu thích {{ $productName }}"
            aria-pressed="{{ $saved ? 'true' : 'false' }}">
        <span aria-hidden="true">{{ $saved ? '♥' : '♡' }}</span>
    </button>
    <p class="error" role="alert" data-wishlist-error hidden></p>
</form>

@pushOnce('scripts')
    <script src="{{ asset('js/wishlist.js') }}" defer></script>
@endPushOnce
