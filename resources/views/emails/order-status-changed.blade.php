<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Cập nhật đơn hàng BeautyPals</title>
</head>
<body style="margin:0;padding:24px;background:#faf6f3;font-family:'Segoe UI',Arial,sans-serif;color:#2b211c;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #eadfd8;border-radius:16px;overflow:hidden;">
        <tr>
            <td style="padding:22px 26px;background:#2b211c;color:#ffffff;">
                <strong style="font-size:20px;letter-spacing:-0.5px;">Beauty<span style="color:#ee92a0;">Pals.</span></strong>
            </td>
        </tr>
        <tr>
            <td style="padding:26px;">
                <h1 style="margin:0 0 12px;font-size:20px;color:#2b211c;">Cập nhật trạng thái đơn hàng</h1>
                <p style="margin:0 0 16px;line-height:1.65;color:#5f504a;">
                    Xin chào <strong>{{ $order->receiver }}</strong>,<br>
                    Kiện hàng <strong>{{ $vendorOrder->vo_code }}</strong> thuộc đơn hàng <strong>{{ $order->order_code }}</strong> vừa được cập nhật trạng thái mới:
                </p>
                <div style="display:inline-block;padding:8px 16px;border-radius:999px;background:#fbeff0;border:1px solid #f6dce0;color:#a34452;font-weight:700;font-size:14px;margin-bottom:18px;">
                    {{ $targetStatus->label() }}
                </div>
                <p style="margin:0 0 20px;font-size:14px;color:#5f504a;line-height:1.6;">
                    Tổng kiện hàng: <strong>{{ number_format((int) $vendorOrder->total, 0, ',', '.') }} ₫</strong><br>
                    Địa chỉ giao: {{ $order->address_text }}
                </p>
                <a href="{{ route('customer.orders.show', $order) }}" style="display:inline-block;padding:11px 22px;border-radius:999px;background:#c45c6a;color:#ffffff;text-decoration:none;font-weight:700;font-size:14px;">
                    Xem chi tiết đơn hàng
                </a>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 26px;background:#fdf9f7;border-top:1px solid #eadfd8;font-size:12px;color:#7a6a63;">
                &copy; {{ date('Y') }} BeautyPals · Mỹ phẩm chính hãng, minh bạch thành phần INCI &amp; chuẩn lô FEFO.
            </td>
        </tr>
    </table>
</body>
</html>

