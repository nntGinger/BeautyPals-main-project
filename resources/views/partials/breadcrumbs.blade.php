@props(['items' => []])

@if (! empty($items))
    <nav class="bp-breadcrumb" aria-label="Đường dẫn">
        @foreach ($items as $item)
            @if (! $loop->first)
                <span class="bp-breadcrumb__sep" aria-hidden="true">/</span>
            @endif

            @if (! empty($item['url']) && ! $loop->last)
                <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            @else
                <span class="bp-breadcrumb__current" aria-current="page">{{ $item['label'] }}</span>
            @endif
        @endforeach
    </nav>
@endif

