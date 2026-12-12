# Bằng chứng QA BeautyPals

Ảnh và dữ liệu từ các lượt Chrome dùng tài khoản demo và fixture SQLite. Các mã đơn và tham chiếu thanh toán xuất hiện trong ảnh là dữ liệu demo. Không gửi giao dịch.

## BP-A11Y-08

| Trạng thái | Ảnh |
| --- | --- |
| 768 px trước/sau | [Before](payment-links-768-before.png) · [After](payment-links-768-after.png) |
| Focus bàn phím | [375 px](payment-links-375-focus.png) · [1280 px](payment-links-1280-focus.png) |

Các link «Mở cổng» tới hai route gateway trong fixture dùng gạch chân ở mặc định, hover, focus và khi trở về sau khi đã mở link. Axe báo hai node trước sửa ở những viewport nơi cụm văn bản hiện trong vùng đọc. Sau sửa, axe ghi nhận 0 vi phạm ở 375, 768, 1280 và 320 px. NVDA 2026.3.2 đọc «Mở cổng, link» cho cả hai hàng. [Dữ liệu axe, computed style và trích lời đọc](payment-links-results.json)

## Ảnh các lượt QA trước

| Hạng mục | Chứng cứ |
| --- | --- |
| Product Detail 375 px | [Before](product-375-before.png) · [After](product-375-after.png) |
| Gallery có focus | [768 px](gallery-768-focus.png) · [1280 px](gallery-1280-focus.png) |
| Review validation | [Before](review-375-before.png) · [After](review-375-after.png) |
| Ghost hover 768 px | [Before](ghost-768-before.png) · [After](ghost-768-after.png) |
| Ingredient 375 px | [Focus sau xóa](ingredient-375-focus.png) |
| Admin Hero | [Before](admin-hero-375-before.png) · [After](admin-hero-375-after.png) |
| Admin KPI | [Before](admin-kpi-375-before.png) · [After](admin-kpi-375-after.png) |
| Vendor KPI | [Before](vendor-kpi-375-before.png) · [After](vendor-kpi-375-after.png) |

## Kết quả hồi quy

PHP lint 105 view đã biên dịch, Blade, JavaScript syntax, Vite và Pint 221 file đều exit 0. PHPUnit trên SQLite in-memory đạt 315 PASS, 0 FAIL, 0 SKIP, 2.314 assertions. Cảnh báo về gói tùy chọn fontaine xuất hiện khi Vite build. [Báo cáo QA](../PHASE_2_FINAL_REPORT.md)
