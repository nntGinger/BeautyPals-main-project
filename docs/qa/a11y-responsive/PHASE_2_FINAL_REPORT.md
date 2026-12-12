# BeautyPals · Báo cáo nghiệm thu A11y Phase 2

Ngày 11/12/2026. Nhánh main tại HEAD 29ca2fdef78697880432851c35b98a29653f8082. Website demo tại http://localhost:8081. Gallery nhiều ảnh, Review và Return/Refund dùng Laravel trên SQLite tạm tại 127.0.0.1:18086. Fixture gọi các route và quyền truy cập của ứng dụng.

**18 nhóm lỗi riêng đã sửa.** Phase 1 có 14 nhóm. Phase 2 có ba nhóm contrast từ axe và một lỗi validation của Review phát hiện trên fixture. 226 lượt axe cần xem lại là số lượt phần tử, có thể lặp giữa các viewport.

## A. Manual Review Summary

| Nhóm | Số lượng | Trạng thái |
| --- | --- | --- |
| PASS | 14 | Đã kiểm lại và đạt trên các mẫu đã đo. |
| FIXED & RETESTED | 3 | Admin Hero, Admin KPI và Vendor KPI. |
| BLOCKED | 0 | Trong 17 nhóm needs-review. |
| NOT TESTED | 0 | Trong 17 nhóm needs-review. Giới hạn của NVDA xem riêng bên dưới. |

Chrome 158.0.8127.108 và axe-core 4.14.1. Đo độ tương phản từ màu foreground, opacity của phần tử và pixel nền tại nơi glyph được vẽ. So sánh ảnh có chữ và ảnh chỉ ẩn nét chữ để loại phần nền nằm ngoài nét. Dữ liệu chi tiết giữ rule ID, selector, route, viewport, mẫu chữ, ngưỡng và tỷ lệ. [WCAG 2.2](https://www.w3.org/TR/WCAG22/) · Số đo trước sửa (đối chiếu bằng chứng QA trong repository) · Số đo sau sửa (đối chiếu bằng chứng QA trong repository)

| ID | Nhóm | Route | Rule / WCAG SC | Lượt | Kết quả | Lý do cần kiểm tra |
| --- | --- | --- | --- | --- | --- | --- |
| MR-01 | Admin KPI gradient | /admin | color-contrast · 1.4.3 | 15 | FIXED & RETESTED | Cần lấy nền thực ngay dưới nét chữ, có tính opacity. |
| MR-02 | Admin hero gradient | /admin | color-contrast · 1.4.3 | 9 | FIXED & RETESTED | Cần lấy nền thực ngay dưới nét chữ, có tính opacity. |
| MR-03 | Homepage CSS illustration | / | color-contrast · 1.4.3 | 18 | PASS | Cần lấy nền thực ngay dưới nét chữ, có tính opacity. |
| MR-04 | Product ingredient table | /products/kem-chong-nang-la-roche-posay-anthelios-oil-control | color-contrast · 1.4.3 | 8 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |
| MR-05 | Vendor KPI gradient | /vendor | color-contrast · 1.4.3 | 9 | FIXED & RETESTED | Cần lấy nền thực ngay dưới nét chữ, có tính opacity. |
| MR-06 | Wishlist toggle | /customer/wishlist | label-content-name-mismatch · 2.5.3 / 4.1.2 | 6 | PASS | Icon ẩn với công nghệ hỗ trợ, không có chữ hiển thị cần so khớp. Nút có tên sản phẩm và aria-pressed. |
| MR-07 | admin table | /admin | color-contrast · 1.4.3 | 28 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |
| MR-08 | admin-orders table | /admin/orders | color-contrast · 1.4.3 | 32 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |
| MR-09 | admin-settlements table | /admin/settlements | color-contrast · 1.4.3 | 1 | PASS | Chữ nằm ngoài vùng thấy ban đầu của bảng. Đã cuộn đến glyph trước khi đo lại. |
| MR-10 | audit-logs table | /admin/audit-logs | color-contrast · 1.4.3 | 1 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |
| MR-11 | ingredients table | /admin/ingredients | color-contrast · 1.4.3 | 34 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |
| MR-12 | inventory table | /vendor/inventory | color-contrast · 1.4.3 | 28 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |
| MR-13 | moderation table | /admin/products | color-contrast · 1.4.3 | 11 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |
| MR-14 | users table | /admin/users | color-contrast · 1.4.3 | 14 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |
| MR-15 | vendor table | /vendor | color-contrast · 1.4.3 | 7 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |
| MR-16 | vendor-orders table | /vendor/orders | color-contrast · 1.4.3 | 4 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |
| MR-17 | vendor-settlements table | /vendor/settlements | color-contrast · 1.4.3 | 1 | PASS | Vùng cuộn và đường viền làm phép đo toàn hộp có thể lấy nhầm pixel. |

## B. Accessibility

| Component | WCAG SC | Vấn đề | Kết quả trước | Kết quả sau | Evidence |
| --- | --- | --- | --- | --- | --- |
| Admin KPI gradient | 1.4.3 | Chữ trắng trên đầu gradient KPI | 4,260:1 | 4,943:1 · Dùng màu nền hành động đã kiểm tra và giảm lớp sáng trên ô biểu tượng. | [Before](evidence/admin-kpi-375-before.png) · [After](evidence/admin-kpi-375-after.png) |
| Admin hero gradient | 1.4.3 | Chữ trên gradient và đường viền trang trí | 2,826:1 | 4,688:1 · Làm tối đầu gradient, bỏ opacity của chữ, giảm độ sáng viền trang trí và dùng outline sáng trên nền tối. | [Before](evidence/admin-hero-375-before.png) · [After](evidence/admin-hero-375-after.png) |
| Vendor KPI gradient | 1.4.3 | Chữ hồng nhạt trên gradient KPI | 4,341:1 | 4,982:1 · Làm tối đầu gradient KPI trong cùng tông hồng. | [Before](evidence/vendor-kpi-375-before.png) · [After](evidence/vendor-kpi-375-after.png) |
| Review form | 3.3.1 / 3.3.2 / 4.1.2 | Gửi form thiếu số sao | Focus BODY, lỗi chưa liên kết với trường | Focus validation-errors, rating có aria-invalid và mô tả lỗi | [Before](evidence/review-375-before.png) · [After](evidence/review-375-after.png) |

Phase 1 quét 111 lượt, 0 vi phạm tự động sau sửa. Phase 2 kiểm tra lại 64 trạng thái trang × viewport, 0 vi phạm axe trong phạm vi này. Báo cáo không thay thế kiểm tra hợp chuẩn toàn website. Axe và hình học Phase 2 (đối chiếu bằng chứng QA trong repository)

## C. Screen Reader

NVDA 2026.3.2 portable + Chrome 158.0.8127.108 trên Windows. Kết quả OBSERVED có câu đọc từ nhật ký phát ngôn của chính NVDA. Bằng chứng bàn phím và trạng thái DOM được đối chiếu riêng. Các mục không thu được câu đọc phù hợp được ghi NOT TESTED hoặc PARTIAL. Trích đoạn lời đọc NVDA đã lọc (đối chiếu bằng chứng QA trong repository)

| Role | Page | Component | NVDA Result | Keyboard Result | Evidence |
| --- | --- | --- | --- | --- | --- |
| Guest | /login | Email và required | OBSERVED | Focus điều khiển trong lượt NVDA | SR-01 |
| Guest | /login | Mật khẩu và required | OBSERVED | Focus điều khiển trong lượt NVDA | SR-02 |
| Guest | /login | Hiện/ẩn mật khẩu | OBSERVED | Space bật và tắt | SR-03 |
| Guest | /login | Nút đăng nhập | OBSERVED | Focus điều khiển trong lượt NVDA | SR-04 |
| Guest | /login | Lỗi đăng nhập rỗng | OBSERVED | Enter gửi form rỗng | SR-05 |
| Guest | /register | Tên, vai trò và required | OBSERVED | Focus điều khiển trong lượt NVDA | SR-06 |
| Guest | /register | Email, vai trò và required | OBSERVED | Focus điều khiển trong lượt NVDA | SR-07 |
| Guest | /register | Lỗi đăng ký rỗng | OBSERVED | Enter gửi form rỗng | SR-08 |
| Guest | / | Skip link và vùng main | OBSERVED | Enter chuyển focus tới main | SR-09 |
| Guest | / | Liên kết điều hướng Sản phẩm | OBSERVED | Focus điều khiển trong lượt NVDA | SR-10 |
| Guest | /products | Tìm kiếm Catalog | OBSERVED | Focus điều khiển trong lượt NVDA | SR-11 |
| Guest | /products | Bộ lọc danh mục | OBSERVED | Focus điều khiển trong lượt NVDA | SR-12 |
| Guest | /products | Sắp xếp Catalog | OBSERVED | Focus điều khiển trong lượt NVDA | SR-13 |
| Guest | /products | Liên kết sản phẩm | OBSERVED | Focus điều khiển trong lượt NVDA | SR-14 |
| Guest | /products/nuoc-hoa-hong-klairs-supple-preparation-unscented | Gallery thumbnail 2 và trạng thái | OBSERVED | Tab/Shift+Tab, Space, Enter và rời nhóm trong Chrome | SR-15 |
| Customer | /customer/wishlist | Nút yêu thích | OBSERVED | Focus điều khiển trong lượt NVDA | SR-16 |
| Customer | /customer/orders | Đơn hàng và link chi tiết | OBSERVED | Đã kiểm tra điều khiển tương ứng bằng focus hoặc Tab trong các lượt Chrome | SR-17 |
| Customer | /customer/order-items/1/review | Điểm sao bắt buộc | OBSERVED | Đã kiểm tra điều khiển tương ứng bằng focus hoặc Tab trong các lượt Chrome | SR-18 |
| Customer | /customer/order-items/1/review | Nội dung đánh giá | OBSERVED | Focus điều khiển trong lượt NVDA | SR-19 |
| Customer | /customer/order-items/1/review | Thông báo Review sau submit rỗng | OBSERVED | Enter gửi form rỗng, focus vào tóm tắt lỗi | SR-20 |
| Customer | /customer/return-requests/1 | Link về yêu cầu trả hàng | OBSERVED | Đã kiểm tra điều khiển tương ứng bằng focus hoặc Tab trong các lượt Chrome | SR-21 |
| Customer | /customer/checkout | Radio chọn địa chỉ | OBSERVED | Đã kiểm tra điều khiển tương ứng bằng focus hoặc Tab trong các lượt Chrome | SR-22 |
| Vendor | /vendor | Điều hướng dashboard Vendor | OBSERVED | Focus điều khiển trong lượt NVDA | SR-23 |
| Vendor | /vendor/orders | Link xem đơn trong bảng Vendor | OBSERVED | Đã kiểm tra điều khiển tương ứng bằng focus hoặc Tab trong các lượt Chrome | SR-24 |
| Vendor | /vendor/products/create | Tên sản phẩm bắt buộc | OBSERVED | Focus điều khiển trong lượt NVDA | SR-25 |
| Vendor | /vendor/return-requests/1 | Nút duyệt yêu cầu | OBSERVED | Focus điều khiển trong lượt NVDA | SR-26 |
| Admin | /admin | Liên kết điều hướng Admin Hero | OBSERVED | Focus điều khiển trong lượt NVDA | SR-27 |
| Admin | /admin/orders | Link xem đơn trong bảng Admin | OBSERVED | Đã kiểm tra điều khiển tương ứng bằng focus hoặc Tab trong các lượt Chrome | SR-28 |
| Admin | /admin/return-requests/3 | Mã tham chiếu hoàn tiền | OBSERVED | Focus điều khiển trong lượt NVDA | SR-29 |
| Admin | /admin/return-requests/3 | Xác nhận hoàn tiền, checkbox | OBSERVED | Focus điều khiển trong lượt NVDA | SR-30 |
| Admin | /admin/ingredients/create | Tên nguyên liệu bắt buộc | OBSERVED | Focus điều khiển trong lượt NVDA | SR-31 |
| Admin | /admin/ingredients/create | Lỗi Admin khi gửi nguyên liệu rỗng | OBSERVED | Enter gửi form rỗng | SR-32 |
| Admin | /admin/ingredients | Hộp xác nhận xóa thành phần | OBSERVED | Enter mở, đã hủy qua Chrome, focus về trigger | SR-33 |

Đối chiếu cấu trúc heading của 16 trang trong Chrome. Mọi trang có một H1 trong main và không phát hiện nhảy cấp trong mẫu (0 trường hợp). Thử thu lời đọc heading đại diện bằng focus tạm trong phiên Chrome ghi được 0/25 mẫu. Thứ tự heading bằng phím điều hướng NVDA giữ trạng thái NOT TESTED. Cấu trúc heading và kết quả NVDA (đối chiếu bằng chứng QA trong repository)

VoiceOver, duyệt hết nội dung động, mọi biến thể lỗi và xác nhận giao dịch thực tế chưa được kiểm tra. Chrome/NVDA dùng thông báo trình duyệt tiếng Anh cho trường required rỗng. Hai thông báo Laravel khi gửi form Admin nguyên liệu rỗng cũng xuất hiện bằng tiếng Anh. Các kết quả nói trên chỉ áp dụng cho điều khiển có bằng chứng.

## D. Responsive

| Viewport (CSS px) | Trạng thái trang đã mở | Tràn ngang toàn trang | Vi phạm axe |
| --- | --- | --- | --- |
| 375 × 900 | 16 | 0 | 0 |
| 768 × 900 | 16 | 0 | 0 |
| 1280 × 900 | 16 | 0 | 0 |
| 320 × 900 | 16 | 0 | 0 |

Gallery đổi ảnh và Tab rời nhóm ở 4/4 viewport. Disclosure xác nhận xóa bản nháp đóng bằng Escape và trả focus về trigger ở 4/4 viewport. Các bảng rộng cuộn trong vùng riêng. Ảnh được chụp tại 375, 768 và 1280 px. 320 px là kiểm tra reflow bổ sung. Trang tổng hợp ảnh (đối chiếu bằng chứng QA trong repository)

## E. Regression

| Kiểm thử | Lệnh kiểm tra | Kết quả |
| --- | --- | --- |
| Git whitespace | git diff --check | Exit 0 |
| Blade | docker exec beautypals-main-project-app-1 php artisan view:cache | Exit 0 |
| PHP lint | find app bootstrap config database routes tests storage/framework/views -name "*.php" -print0 \| xargs -0 -n 1 php -l | Exit 0 · 326 file PHP và view đã biên dịch |
| JavaScript | node --check trên public/js và resources/js | Exit 0 · 9 file |
| Pint | docker exec beautypals-main-project-app-1 ./vendor/bin/pint --test | Exit 0 · 221 file |
| Vite | npm run build | Exit 0 · cảnh báo fontaine tùy chọn |
| PHPUnit | APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= vendor/bin/phpunit | Exit 0 · 315 PASS / 0 FAIL / 0 SKIP · 2314 assertions |

PHPUnit dùng SQLite in-memory. Có thể xem kết quả chi tiết trong log. Log hồi quy nghiệm thu (đối chiếu bằng chứng QA trong repository)

## Tệp đã sửa

**Mã nguồn Phase 2**

- resources/views/admin/dashboard.blade.php
- resources/views/vendor/dashboard.blade.php
- resources/views/customer/reviews/create.blade.php

**Mã nguồn tích lũy trong working tree (Phase 1 + Phase 2)**

- public/css/beautypals.css
- public/js/product-actions.js
- public/js/product-form.js
- public/js/return-forms.js
- resources/views/admin/audit-logs/index.blade.php
- resources/views/admin/dashboard.blade.php
- resources/views/admin/ingredients/_form.blade.php
- resources/views/admin/settlements/index.blade.php
- resources/views/admin/vendors/index.blade.php
- resources/views/admin/vendors/show.blade.php
- resources/views/auth/login.blade.php
- resources/views/auth/register.blade.php
- resources/views/catalog/index.blade.php
- resources/views/catalog/show.blade.php
- resources/views/customer/cart/index.blade.php
- resources/views/customer/checkout/index.blade.php
- resources/views/customer/orders/index.blade.php
- resources/views/customer/orders/show.blade.php
- resources/views/customer/reviews/create.blade.php
- resources/views/layouts/app.blade.php
- resources/views/partials/flash.blade.php
- resources/views/returns/show.blade.php
- resources/views/vendor/dashboard.blade.php
- resources/views/vendor/products/_form.blade.php
- resources/views/vendor/products/_sku-row.blade.php
- resources/views/vendor/products/index.blade.php
- resources/views/vendor/register.blade.php
- resources/views/vendor/settlements/index.blade.php
- public/js/accessibility.js

**Tài liệu trong thư mục docs/qa/a11y-responsive**

- A11Y_AUDIT_REPORT.md
- RESPONSIVE_AUDIT_REPORT.md
- KEYBOARD_TEST_MATRIX.md
- PHASE_2_FINAL_REPORT.md

## Trạng thái bàn giao

Đã bàn giao bản sửa và bằng chứng cho các luồng đã kiểm tra. Kết luận WCAG 2.2 AA toàn website vẫn để mở. Git giữ nhánh main, các bản sửa chưa stage hoặc commit. Không cần tạo giao dịch trong MySQL demo để xác minh các luồng này.

## Nghiệm thu checklist BP-A11Y-01 đến BP-A11Y-07

**7/7 PASS trong phạm vi checklist.** Lượt bổ sung chỉ sửa BP-A11Y-02, 03 và 07. Bốn mã còn lại tham chiếu bằng chứng Phase 1 hoặc Phase 2 đã có. Hai đơn phục vụ kiểm tra nhãn được tạo trong SQLite cô lập. Không gửi form thanh toán hoặc lưu sản phẩm.

| ID | Root Cause | File Changed | Before | After | Verification | Status |
| --- | --- | --- | --- | --- | --- | --- |
| BP-A11Y-01 | Chữ trắng trên nền accent cũ | resources/views/layouts/app.blade.php, public/css/beautypals.css | 4,12:1 | 4,88:1 mặc định và 5,99:1 hover/active ở nút đăng nhập | Kết quả Phase 1 trong phần A06. Hover nút chính đo lại vẫn 5,99:1 | PASS |
| BP-A11Y-02 | Quy tắc hover chung đổi nền ghost sang hồng đậm, chữ vẫn tối | resources/views/layouts/app.blade.php | 2,622:1 hover/active trên button và anchor | 14,615:1 hover/active với chữ #2B211C trên nền #FAF6F3. Default và focus 15,706:1 trên nền trắng | Chrome computed style ở 375, 768, 1280, 320 px. Focus bàn phím hiện outline #A34452, 3 px, 5,99:1. Before/After (đối chiếu bằng chứng QA trong repository) | PASS |
| BP-A11Y-03 | Select thiếu label mô tả đơn hàng | resources/views/customer/payments/index.blade.php | 3 select thiếu tên trong fixture. Axe báo select-name | 3 tên chứa mã từng đơn, không trùng ID. Axe hết lỗi select-name | DevTools và Tab trên cả bốn viewport. NVDA đọc đúng mã và vai trò combo box cho 2 đơn fixture. Lời đọc NVDA (đối chiếu bằng chứng QA trong repository) | PASS |
| BP-A11Y-04 | Màu nhãn đơn hàng trên nền trắng | resources/views/customer/orders/show.blade.php | 3,84:1 | 5,35:1 | A07 và số đo cặp màu Phase 1 | PASS |
| BP-A11Y-05 | Màu chữ trên đầu sáng của gradient Vendor KPI | resources/views/vendor/dashboard.blade.php | 4,341:1 đo dưới glyph | 4,982:1 thấp nhất trong mẫu | MR-05 và ảnh contrast Phase 2 ở phần B | PASS |
| BP-A11Y-06 | Màu Pending quá sáng trên nền trắng | resources/views/admin/vendors/index.blade.php, resources/views/admin/vendors/show.blade.php | 3,15:1 | 5,25:1 | A07 và số đo cặp màu Phase 1 | PASS |
| BP-A11Y-07 | Xóa node chứa nút đang focus mà không có điểm nhận focus | public/js/product-ingredients.js | Focus về BODY sau khi xóa | Focus đến nút Bỏ hàng kế, hàng trước hoặc ô tìm kiếm | 16 ca Enter/Space theo thứ tự đầu, giữa, cuối, duy nhất và 4 ca chuột. Tab/Shift+Tab tiếp tục hoạt động. Ma trận và ảnh (đối chiếu bằng chứng QA trong repository) | PASS |

Chrome 158.0.8127.108 và axe-core 4.14.1. Payment Simulator và Vendor Product Create cùng vừa viewport tại 375, 768, 1280 và 320 px. Bảng thanh toán cuộn ngang trong khung riêng khi cần. Ở lượt xác minh BP-A11Y-01–07, axe trên Payment Simulator báo link-in-text-block cho các link cổng thanh toán đã có ở Before. Vendor Product Create ghi nhận 0 vi phạm axe trong mẫu After.

PHP lint đạt trên hai view Blade đã biên dịch. Blade compilation, JavaScript syntax, Vite build, Pint và git diff --check đều đạt. PHPUnit trên SQLite in-memory đạt 315 PASS, 0 FAIL, 0 SKIP với 2.314 assertions. Vite có cảnh báo về fontaine tùy chọn. Log hồi quy (đối chiếu bằng chứng QA trong repository)

NVDA 2026.3.2 + Chrome đã xác minh tên và vai trò của hai ô chọn, cùng trạng thái collapsed. Các trạng thái mở danh sách và đọc từng phương thức, điều hướng heading bằng NVDA, VoiceOver và giao dịch thực tế chưa nằm trong lượt này.

Bằng chứng trước/sau được lưu riêng cho đúng ba mã sửa. Mở bộ bằng chứng (đối chiếu bằng chứng QA trong repository)

## Nghiệm thu trước Pull Request

**Checklist gốc 7/7 PASS. BP-A11Y-08 PASS.** Có 22 nhóm lỗi riêng đã sửa qua các lượt QA, gồm 18 tại mốc nghiệm thu Phase 2 đầu tiên, ba mục còn mở của checklist Word và một lỗi phân biệt liên kết cổng thanh toán.

| ID | Trước | Sau | Kiểm chứng |
| --- | --- | --- | --- |
| BP-A11Y-08 · WCAG 1.4.1 | Hai link «Mở cổng» trên /customer/payments/simulator chỉ phân biệt bằng màu, 2,62:1 so với chữ xung quanh | Thêm gạch chân ở selector .payment-gateway-link. Tên, href và màu giữ nguyên | Tab và Enter mở được cả hai route cổng. Gạch chân hiện ở mặc định, hover, focus và sau khi quay lại từ cổng. Axe ghi nhận 0 vi phạm sau sửa ở 375/768/1280/320 px. NVDA đọc cả hai link. |

Chromium bảo vệ thông tin lịch sử duyệt khi gọi getComputedStyle. Trạng thái sau khi mở link được kiểm tra bằng điều hướng thực tế và ảnh khi quay lại. Hai trang cổng được mở bằng GET trên SQLite cô lập.

Không có tràn ngang toàn trang ở 375, 768, 1280 hoặc 320 px trên Payment Simulator. Kiểm thử bằng bàn phím ở cả bốn viewport. Các giới hạn về điều hướng heading bằng NVDA và VoiceOver từ phần C vẫn áp dụng.

Đã chạy lại git diff --check, php artisan view:cache, php -l trên 105 view Blade đã biên dịch, node --check trên public/js và resources/js, npm run build và vendor/bin/pint --test trên 221 file. PHPUnit bằng DB_CONNECTION=sqlite DB_DATABASE=:memory: đạt 315 PASS, 0 FAIL, 0 SKIP và 2.314 assertions.

[Bằng chứng screenshot và dữ liệu QA có thể xem trong PR](evidence/README.md)
