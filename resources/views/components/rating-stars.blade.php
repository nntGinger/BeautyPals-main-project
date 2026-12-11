@props(['rating'])

<span class="rating-stars" aria-hidden="true">{{ str_repeat('★', $rating) }}{{ str_repeat('☆', 5 - $rating) }}</span>
