@extends('layouts.app')

@section('title', '404 — Không tìm thấy trang')

@section('content')
    <div class="card error-card" style="text-align: center; max-width: 640px; margin: 2.5rem auto; padding: 3rem 2rem;">
        <div style="display: inline-flex; align-items: center; justify-content: center; width: 84px; height: 84px; border-radius: 50%; background: #faf1ef; color: var(--accent-dark); margin-bottom: 1.5rem;">
            <svg viewBox="0 0 24 24" width="42" height="42" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/>
                <path d="m21 21-4.3-4.3"/>
                <path d="M8 11h6"/>
            </svg>
        </div>

        <div>
            <span style="display: inline-block; padding: 0.25rem 0.85rem; background: #faf1ef; color: var(--accent-dark); border-radius: 999px; font-size: 0.78rem; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 0.8rem;">
                HTTP 404 · Không tìm thấy trang
            </span>
        </div>

        <h1 style="color: var(--ink); font-size: 1.75rem; margin-bottom: 0.8rem;">
            Trang bạn tìm kiếm không tồn tại
        </h1>

        <p style="color: var(--muted); font-size: 1rem; line-height: 1.6; max-width: 500px; margin: 0 auto 1.8rem;">
            Liên kết có thể đã bị thay đổi, sản phẩm đã ngừng hiển thị hoặc địa chỉ nhập chưa chính xác.
        </p>

        <div style="display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
            <a href="{{ route('catalog.index') }}" class="btn">
                Khám phá sản phẩm &rarr;
            </a>
            <a href="{{ route('home') }}" class="btn btn-ghost">
                Về trang chủ
            </a>
        </div>
    </div>
@endsection

