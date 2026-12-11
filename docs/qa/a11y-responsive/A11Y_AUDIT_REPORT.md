# BeautyPals · Accessibility audit

Nhánh main, HEAD 29ca2fdef78697880432851c35b98a29653f8082. Các bản sửa nằm trong working tree. S3-07-08.patch đã có từ đầu. Website local tại http://localhost:8081. Docker Compose phục vụ Nginx, PHP 8.4.28 và MySQL. Laravel 13.36.0. Tận dụng tài khoản demo có sẵn qua đăng nhập thông thường.

Chuẩn đối chiếu [WCAG 2.2](https://www.w3.org/TR/WCAG22/). Chrome 158.0.8127.108 trên Windows, axe-core 4.14.1. Console, HTTP >=400 và lỗi request được ghi trong từng bản ghi JSON. Không thấy lỗi tải hoặc JavaScript ở các trạng thái trang mặc định được đo. Không lưu thông tin đăng nhập trong báo cáo.

## Phát hiện và bản sửa

| ID | Page | Component | WCAG SC | Problem | Severity | Root Cause | Fix | Status |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| A01 | Toàn trang | Điều hướng | 2.4.1 / 2.4.3 | Thiếu đường bỏ qua header dài | High | Tab đi qua toàn bộ nav | Skip link có focus và chuyển vào main | FIXED |
| A02 | Vendor Product Detail | Xác nhận xóa bản nháp | 2.1.1 / 2.4.3 | Escape không đóng | High | JS chỉ xử lý click Hủy | Escape đóng và trả focus về nút mở. Đây là disclosure inline | FIXED |
| A03 | Đăng ký và form quản trị | Validation | 3.3.1 / 3.3.2 / 4.1.2 | Lỗi email xuất hiện, focus ở body và trường thiếu quan hệ với lỗi | High | Thông báo tổng và lỗi từng field chưa liên kết | Focus summary, aria-invalid, aria-describedby và dấu bắt buộc. Đã kiểm chứng runtime cho lỗi email Register | FIXED (Register); các trạng thái backend khác NOT TESTED |
| A04 | Cart / Vendor Products | Nhãn hiển thị và accessible name | 2.5.3 | Tên ghi đè bỏ từ hiển thị | High | aria-label khác tên trên màn hình | Giữ “Xóa sản phẩm” và “Chưa có ảnh” trong tên tương ứng | FIXED |
| A05 | Admin Settlements, Audit Log, Vendor Settlements, Product Detail | Vùng bảng cuộn | 2.1.1 / 2.4.7 | axe yêu cầu điểm focus cho vùng cuộn | Medium | Thiếu vùng đặt tên và tab stop do app quản lý | Vùng có tên và vòng focus khi có cuộn. Chrome vốn đã cho cuộn Admin Settlements trước bản sửa | FIXED |
| A06 | Storefront, Checkout, Dashboard | Nút và tab lọc | 1.4.3 | Chữ trắng trên #C45C6A đạt 4,12:1 | High | Dùng accent trang trí làm nền hành động | Nền #B65060 đạt 4.88:1. Login hover và active đạt 5.99:1 | FIXED |
| A07 | Catalog / Customer Order / Admin Vendors | Badge và metadata | 1.4.3 | Còn hàng 4,41:1. Metadata 3,84:1 hoặc 4,39:1. Pending 3,15:1 | Medium | Các màu chữ quá sáng trên nền sáng | Chỉnh riêng xanh tồn kho, màu hoa cà metadata và vàng pending | FIXED |
| A08 | Homepage / Register / Vendor Register | Liên kết trong đoạn | 1.4.1 | Phân biệt link bằng màu | Medium | Bỏ gạch chân mặc định | Gạch chân liên kết trong phần nội dung tương ứng | FIXED |
| A09 | Catalog và form dùng border chung | Viền input và focus | 1.4.11 / 2.4.7 | Viền trường mặc định quá nhạt | Medium | Dùng token viền trang trí | Viền search 3,81:1 và outline 5,99:1 trên nền trắng. Placeholder 4,61:1 | FIXED trên mẫu đo |
| A10 | Checkout / Product Detail | Nhóm địa chỉ và số lượng | 1.3.1 / 3.3.2 | Địa chỉ thiếu ID riêng và nhãn số lượng ẩn | Medium | Radio dùng nhãn bọc và quantity chỉ có nhãn ẩn | ID radio riêng, nhóm tham chiếu heading, nhãn số lượng hiển thị | FIXED trên mẫu Checkout; SKU của Customer chưa được kích hoạt |
| A11 | Vendor Product / Admin Ingredient | Trường động | 2.4.3 | Focus bị mất khi xóa dòng, thêm SKU không chuyển focus | Medium | DOM đích xóa mà không đặt focus mới | Chuyển focus đến vùng điều khiển kế tiếp theo thao tác | FIXED |
| A12 | Homepage | Chữ trong minh họa CSS | 1.4.3 | Đầu ảnh 2,69:1 và chú thích 3,78:1 tại 375 px | Medium | Chữ sáng trên gradient và chi tiết chai | Đổi hai màu trong minh họa và dịch chai ở viewport nhỏ. Cặp tên cảnh ở 375 px đạt 5,98:1 | FIXED |

Có 12 nhóm sửa accessibility và 2 nhóm sửa responsive. Lỗi axe được đếm theo lượt trang × viewport × quy tắc và theo node. Trạng thái cần xem thủ công, chưa được kiểm thử hoặc bị thiếu dữ liệu được ghi riêng.

| Axe | Trang | Lượt | Lượt × quy tắc báo vi phạm | Node vi phạm (có thể lặp theo viewport) | Node axe cần xem thêm |
| --- | --- | --- | --- | --- | --- |
| Before | 35 | 105 | 100 | 208 | 274 |
| After | 37 | 111 | 0 | 0 | 226 |

Kiểm tra gradient dùng ảnh nền từ Chrome sau khi chỉ ẩn màu chữ, giữ nguyên hình học. Đo màu tại các pixel trong vùng hộp từng dòng chữ theo luminance tương đối WCAG. Hộp có thể gồm khoảng trắng nên tỷ lệ thấp nhất được dùng theo hướng bảo thủ. Tỷ lệ thấp nhất hậu kiểm tra trong cả ba kích thước là 4.86:1.

NOT TESTED · screen reader, tất cả trạng thái validation backend, mọi node axe đánh dấu incomplete, các trình duyệt khác, tương tác đổi gallery nhiều ảnh vì sản phẩm demo kiểm tra thiếu từ hai thumbnail, submit Checkout, xác nhận/xóa dữ liệu thực tế. Mục contrast ngoài các cặp đã đo giữ trạng thái cần xác minh. Khả năng truy cập toàn bộ website theo WCAG 2.2 AA vẫn chưa được xác minh.

Các cặp màu sau sửa đạt 4,94:1 cho badge tồn kho (#28754F/#E6F4EC), 4,84:1 và 5,35:1 cho metadata đơn (#7C6772/#FAF6F3 và #78666E/#FFFFFF), 5,25:1 cho Vendor Pending (#8B6600/#FFFFFF).

## Danh mục trang quan sát qua route

| Role | Page | Route | Accessible | Main Components | Initial Status |
| --- | --- | --- | --- | --- | --- |
| guest | homepage | / | Đã mở · HTTP 200 | nav.nav | color-contrast, link-in-text-block |
| guest | login | /login | Đã mở · HTTP 200 | nav.nav, form.stack | color-contrast |
| guest | register | /register | Đã mở · HTTP 200 | nav.nav, form.stack | color-contrast, link-in-text-block |
| guest | vendor-register | /vendor/register | Đã mở · HTTP 200 | nav.nav, form | color-contrast, link-in-text-block |
| guest | catalog | /products | Đã mở · HTTP 200 | nav.nav, form.bp-catalog__filters | color-contrast |
| guest | product | /products/kem-chong-nang-la-roche-posay-anthelios-oil-control | Đã mở · HTTP 200 | nav.nav, table.bp-pdp__table | color-contrast + tràn ngang |
| customer | customer | /customer | Đã mở · HTTP 200 | nav.nav, form | color-contrast |
| customer | wishlist | /customer/wishlist | Đã mở · HTTP 200 | nav.nav, form, form.wishlist-form | 0 vi phạm axe |
| customer | cart | /customer/cart | Đã mở · HTTP 200 | nav.nav, form, form.bp-cart__quantity | color-contrast, label-content-name-mismatch |
| customer | checkout | /customer/checkout | Đã mở · HTTP 200 | nav.nav, form, form#bp-checkout-form | color-contrast |
| customer | orders | /customer/orders | Đã mở · HTTP 200 | nav.nav, form, nav.bp-orders__nav | color-contrast |
| customer | order | /customer/orders/2 | Đã mở · HTTP 200 | nav.nav, form | color-contrast |
| customer | review | /customer/order-items/{orderItem}/review | BLOCKED fixture/link missing | — | BLOCKED fixture/link missing |
| customer | addresses | /customer/addresses | Đã mở · HTTP 200 | nav.nav, form, details | color-contrast |
| customer | customer-returns | /customer/return-requests | Đã mở · HTTP 200 | nav.nav, form | 0 vi phạm axe |
| customer | customer-return | /customer/return-requests/{returnRequest} | BLOCKED fixture/link missing | — | BLOCKED fixture/link missing |
| customer | notifications | /notifications | Đã mở · HTTP 200 | nav.nav, form | 0 vi phạm axe |
| vendor | vendor | /vendor | Đã mở · HTTP 200 | nav.nav, form, nav.vendor-dashboard__actions, table.operations-table | color-contrast |
| vendor | vendor-products | /vendor/products | Đã mở · HTTP 200 | nav.nav, form | color-contrast, label-content-name-mismatch |
| vendor | vendor-product-create | /vendor/products/create | Đã mở · HTTP 200 | nav.nav, form | color-contrast |
| vendor | vendor-product-detail | /vendor/products/4 | Đã mở · HTTP 200 | nav.nav, form | NOT TESTED |
| vendor | vendor-product-edit | /vendor/products/4/edit | Đã mở · HTTP 200 | nav.nav, form | BLOCKED fixture/link missing |
| vendor | inventory | /vendor/inventory | Đã mở · HTTP 200 | nav.nav, form, table.operations-table | color-contrast |
| vendor | inventory-create | /vendor/inventory/create | Đã mở · HTTP 200 | nav.nav, form | color-contrast |
| vendor | vendor-orders | /vendor/orders | Đã mở · HTTP 200 | nav.nav, form, form.operations-filter, table.operations-table | color-contrast |
| vendor | vendor-returns | /vendor/return-requests | Đã mở · HTTP 200 | nav.nav, form | 0 vi phạm axe |
| vendor | vendor-return | /vendor/return-requests/{returnRequest} | BLOCKED fixture/link missing | — | BLOCKED fixture/link missing |
| vendor | vendor-settlements | /vendor/settlements | Đã mở · HTTP 200 | nav.nav, form, table.operations-table | scrollable-region-focusable |
| admin | admin | /admin | Đã mở · HTTP 200 | nav.nav, form, nav.admin-hero__actions, table.admin-table | 0 vi phạm axe |
| admin | moderation | /admin/products | Đã mở · HTTP 200 | nav.nav, form, form.moderation-filters, table.moderation-table | color-contrast |
| admin | moderation-detail | /admin/products/9 | Đã mở · HTTP 200 | nav.nav, form | color-contrast |
| admin | vendors | /admin/vendors | Đã mở · HTTP 200 | nav.nav, form, table | color-contrast |
| admin | vendor-detail | /admin/vendors/1 | Đã mở · HTTP 200 | nav.nav, form, table | 0 vi phạm axe |
| admin | users | /admin/users | Đã mở · HTTP 200 | nav.nav, form, form.operations-filter, table.operations-table | color-contrast |
| admin | admin-orders | /admin/orders | Đã mở · HTTP 200 | nav.nav, form, form.operations-filter, table.operations-table | color-contrast |
| admin | refunds | /admin/return-requests | Đã mở · HTTP 200 | nav.nav, form | 0 vi phạm axe |
| admin | refund | /admin/return-requests/{returnRequest} | BLOCKED fixture/link missing | — | BLOCKED fixture/link missing |
| admin | admin-settlements | /admin/settlements | Đã mở · HTTP 200 | nav.nav, form, form.operations-filter, table.operations-table | color-contrast, scrollable-region-focusable |
| admin | ingredients | /admin/ingredients | Đã mở · HTTP 200 | nav.nav, form, table.ingredients-table | color-contrast |
| admin | ingredient-create | /admin/ingredients/create | Đã mở · HTTP 200 | nav.nav, form | color-contrast |
| admin | audit-logs | /admin/audit-logs | Đã mở · HTTP 200 | nav.nav, form, form.operations-filter, table.operations-table | color-contrast, scrollable-region-focusable |

Reviews dùng route theo mặt hàng đủ điều kiện. Không thấy link phù hợp trong mẫu đơn hàng. Ba chi tiết Return/Refund cần bản ghi demo theo role. Danh sách phản hồi 200, còn chi tiết BLOCKED do thiếu fixture. Refund có route danh sách /admin/return-requests.

## Kiểm thử code

| Kiểm tra | Command | Kết quả |
| --- | --- | --- |
| PHP lint | php -l trên app, bootstrap, config, database, routes, tests và view đã biên dịch | Exit 0 |
| Blade | php artisan view:cache | Exit 0 |
| JavaScript | node --check trên public/js và resources/js | Exit 0 |
| Pint | vendor/bin/pint --test | Exit 0 · 221 file |
| Vite | npm run build | Exit 0 · plugin báo fontaine tùy chọn |
| PHPUnit | DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= vendor/bin/phpunit | Exit 0 · 315 PASS / 0 FAIL / 0 SKIP · 2.314 assertions |
| Whitespace | git diff --check | Exit 0 |

Bằng chứng ảnh, tệp axe gốc và số đo được bàn giao cùng báo cáo qua thư mục chứng cứ của phiên QA.

## Cập nhật nghiệm thu Phase 2

Kết quả Phase 1 ở trên là số liệu lịch sử. Phase 2 đã rà 17 nhóm needs-review từ 226 lượt phần tử, với 14 PASS và 3 FIXED & RETESTED. Review và chi tiết Return/Refund đã mở được qua fixture SQLite. Báo cáo nghiệm thu có ma trận NVDA và các giới hạn còn lại. [Báo cáo Phase 2](PHASE_2_FINAL_REPORT.md)
