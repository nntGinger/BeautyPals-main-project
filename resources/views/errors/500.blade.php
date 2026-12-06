<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 — Đã xảy ra lỗi hệ thống | BeautyPals</title>
    <style>
        :root {
            --bg: #faf6f3;
            --card: #ffffff;
            --ink: #2b211c;
            --muted: #7a6a63;
            --line: #eadfd8;
            --accent: #c45c6a;
            --accent-dark: #a34452;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 1.5rem;
            font-family: "Segoe UI", system-ui, sans-serif;
            background: var(--bg);
            color: var(--ink);
        }
        .card {
            width: 100%;
            max-width: 580px;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 2.75rem 2rem;
            text-align: center;
        }
        .pill {
            display: inline-block;
            padding: 0.25rem 0.85rem;
            border-radius: 999px;
            background: #fde7e5;
            color: var(--accent-dark);
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            margin-bottom: 1rem;
        }
        h1 {
            margin: 0 0 0.75rem;
            font-size: 1.7rem;
        }
        p {
            margin: 0 auto 1.75rem;
            max-width: 460px;
            color: var(--muted);
            line-height: 1.6;
        }
        .actions {
            display: flex;
            gap: 0.75rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        a {
            display: inline-block;
            padding: 0.7rem 1.25rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
        }
        .btn {
            background: var(--accent);
            color: #fff;
        }
        .btn:hover { background: var(--accent-dark); }
        .btn-ghost {
            border: 1px solid var(--line);
            color: var(--ink);
            background: #fff;
        }
    </style>
</head>
<body>
    <main class="card">
        <span class="pill">HTTP 500 · Lỗi hệ thống</span>
        <h1>Hệ thống đang gặp sự cố tạm thời</h1>
        <p>Chúng tôi đã ghi nhận sự cố và không thể hoàn tất yêu cầu lúc này. Vui lòng thử tải lại trang hoặc quay về trang chủ sau ít phút.</p>
        <div class="actions">
            <a class="btn" href="/">Về trang chủ</a>
            <a class="btn-ghost" href="/products">Xem sản phẩm</a>
        </div>
    </main>
</body>
</html>

