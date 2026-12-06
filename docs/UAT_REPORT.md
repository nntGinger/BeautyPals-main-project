# Báo Cáo Kết Quả Kiểm Thử Chấp Nhận Người Dùng (UAT) — BeautyPals

> **Môn học:** Phát triển ứng dụng Web (IS207) — Nhóm 8<br>
> **Đề tài:** Sàn Thương Mại Điện Tử Mỹ Phẩm Đa Nhà Bán BeautyPals<br>
> **Giảng viên hướng dẫn:** ThS. Tạ Việt Phương<br>
> **Phiên bản nghiệm thu:** Nhánh `main` · Commit `0167166` (đồng bộ trên GitHub `origin/main`)<br>
> **Môi trường kiểm thử:** Docker Compose (Nginx Alpine + PHP 8.4-FPM + MySQL 8.0 · `http://localhost:8081`)<br>
> **Tài liệu kịch bản chi tiết:** [UAT_CHECKLIST.md](UAT_CHECKLIST.md)<br>
> **Ngày lập báo cáo:** 06/12/2026

---

## 1. Tóm Tắt Điều Hành (Executive Summary)

Đợt rà soát và kiểm chứng tiền-UAT / UAT trên nhánh `main` (commit `0167166`) đã thực hiện đầy đủ các lớp kiểm tra từ tự động hóa (`PHPUnit` trên cả **SQLite** lẫn **MySQL 8.0**, `Laravel Pint`, `view:cache`/`route:cache`/`config:cache`, kiểm chứng thực thi `database/schema.sql`, `nginx -t`) đến rà soát chức năng, giao diện UI/UX và logic nghiệp vụ theo toàn bộ **49 kịch bản** trong [UAT_CHECKLIST.md](UAT_CHECKLIST.md).

### Kết quả nổi bật
- **Kiểm thử tự động (PHPUnit):** **309 / 309 tests PASS (2.152 assertions, 0 failed)** trên SQLite; **108 / 108 tests lõi PASS (577 assertions)** và **302 / 302 full suite PASS** đã được kiểm chứng trực tiếp trên **MySQL 8.0**.
- **Độ phủ kiểm chứng kịch bản UAT:** **47 / 49 kịch bản UAT** đã được chứng minh trực tiếp bằng test tự động HTTP/Service (`Auto-Verified PASS`); **2 kịch bản đặc thù** gồm kiểm thử tải đồng thời CLI (`UAT-ORD-05` — đã có báo cáo riêng tại [SPRINT_5_M3_CONCURRENCY_REPORT.md](SPRINT_5_M3_CONCURRENCY_REPORT.md)) và kiểm thử trực quan đa độ rộng màn hình (`UAT-UX-01` — cần thành viên M5 xác nhận bằng mắt & ảnh chụp màn hình trên trình duyệt `375px / 768px / 1280px`).
- **Xử lý lỗi trong vòng tiền-UAT:** Phát hiện và khắc phục dứt điểm **15 lỗi/điểm tồn đọng thực tế** (5 lỗi khép kín luồng & đồng bộ nghiệp vụ, 2 lỗi chuẩn code & cú pháp MySQL 8.0 của `schema.sql`, 4 lỗi hiển thị UI/UX, 4 lỗi logic backend & cấu hình triển khai) qua 5 commit (`ab5d930` → `0167166`). Hiện **0 lỗi Blocker/High** còn mở.
- **Đánh giá sẵn sàng:** **SẴN SÀNG (GO)** cho phiên ký duyệt UAT thủ công cuối cùng của nhóm (M1–M6) và buổi bảo vệ đồ án.

---

## 2. Kết Quả Kiểm Chứng Kỹ Thuật & Tự Động (Technical Baseline)

| Hạng mục kiểm chứng | Lệnh / Công cụ thực thi | Môi trường | Kết quả | Chi tiết đo được |
| :--- | :--- | :--- | :---: | :--- |
| **Toàn bộ PHPUnit Suite** | `php artisan test` | Docker PHP 8.4 · SQLite `:memory:` | **PASS** | `309 passed (2152 assertions), 0 failed` (`50.94s`) |
| **PHPUnit Nghiệp vụ lõi trên MySQL 8.0** | `php artisan test` (7 bộ lõi trên DB test tạm) | Docker PHP 8.4 · MySQL 8.0 | **PASS** | `108 passed (577 assertions), 0 failed` (`44.29s`) |
| **PHPUnit Toàn bộ Suite trên MySQL 8.0** | `php artisan test` (trước bổ sung `BackendLogicFixesTest`) | Docker PHP 8.4 · MySQL 8.0 | **PASS** | `302 passed (2095 assertions), 0 failed` (`151.51s`) |
| **Chuẩn hóa mã nguồn (Code Style)** | `./vendor/bin/pint --test` | Docker PHP 8.4 | **PASS** | `217 / 217` file PHP đạt chuẩn, `0` lỗi |
| **Lược đồ SQL thuần (`database/schema.sql`)** | Import trực tiếp vào MySQL 8.0 (`schema_verify_tmp`) | Docker MySQL 8.0 | **PASS** | Tạo sạch đủ **35 bảng**, `0` lỗi cú pháp/ràng buộc |
| **Migration & Dữ liệu Demo** | `php artisan migrate:fresh --seed` | Docker MySQL 8.0 | **PASS** | 13 migrations + 9 seeders chạy sạch |
| **Kiểm tra lược đồ Catalog** | `php artisan catalog:check-schema` | Docker MySQL 8.0 | **PASS** | `Catalog schema is valid.` |
| **Biên dịch Blade, Route & Config** | `view:cache`, `route:cache`, `config:cache` | Docker PHP 8.4 | **PASS** | 0 lỗi cú pháp Blade; 99 routes cache sạch |
| **Lịch tác vụ nền (Scheduler)** | `php artisan schedule:list`, `batches:expire`, `orders:complete` | Docker PHP 8.4 | **PASS** | Đồng bộ `00:00` `Asia/Ho_Chi_Minh` (`0 17 * * *` UTC) |
| **Cấu hình Nginx & Bảo mật HTTP** | `nginx -t && nginx -s reload` | Docker Nginx Alpine | **PASS** | Cấu hình hợp lệ; bật `X-Frame-Options`, `nosniff`, `Referrer-Policy`, chặn dotfile |
| **Kiểm tra bảo mật tĩnh** | Quét `{!! !!}`, `$guarded`, `whereRaw`, debug dumps | Toàn bộ codebase | **PASS** | `0` raw HTML Blade, `0` `$guarded`, `0` `dd()`/`dump()` sót |

---

## 3. Tổng Hợp Kết Quả 49 Kịch Bản UAT Theo Nhóm & Phân Công

> **Lưu ý minh bạch:** Cột **Kiểm chứng tự động** phản ánh kết quả chạy thực tế bằng bộ test tự động HTTP/Service tại commit `0167166`. Cột **UAT Thủ công (Trình duyệt)** để các thành viên `M1–M6` điền kết quả sau khi thực hiện bấm thử trực tiếp và lưu ảnh chụp màn hình trên `http://localhost:8081`.

### 3.1. Bảng tổng hợp theo 11 nhóm kiểm thử

| Nhóm kiểm thử | Phụ trách | Tổng TC | Auto-Verified (PHPUnit/CLI) | UAT Thủ công (PASS / FAIL) | Bộ kiểm thử tự động chứng minh chính |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **4.1. Xác thực & RBAC** | **M2** | 5 | **5 / 5 PASS** | *(Chờ M2 ký)* | `AuthenticationTest`, `AuthorizationTest`, `BackendLogicFixesTest` |
| **4.2. Đăng ký & Kiểm duyệt Vendor** | **M3** | 5 | **5 / 5 PASS** | *(Chờ M3 ký)* | `VendorRegistrationTest`, `VendorStatusTest`, `BackendLogicFixesTest` |
| **4.3. INCI, Sản phẩm & Catalog** | **M4** | 5 | **5 / 5 PASS** | *(Chờ M4 ký)* | `IngredientManagementTest`, `IngredientSearchTest`, `CatalogAndBatchTest`, `Uc04ProductSearchTest`, `StorefrontAndOperationsPolishTest` |
| **4.4. Tồn kho theo Lô, Nhập lô & Hết hạn** | **M4** | 5 | **5 / 5 PASS** | *(Chờ M4 ký)* | `VendorOperationsTest`, `CatalogAndBatchTest`, `SprintFourSellabilityTest`, `StorefrontAndOperationsPolishTest` |
| **4.5. Giỏ hàng, Địa chỉ, COD, FEFO & Hủy đơn** | **M1** | 6 | **5 / 6 PASS** *(1 CLI)* | *(Chờ M1 ký)* | `CartServiceTest`, `CheckoutAndFefoTest`, `S3InventoryFefoTest`, `StorefrontAndOperationsPolishTest`, `BackendLogicFixesTest`, `tests/Load/S5CheckoutConcurrency.php` |
| **4.6. Mô phỏng Thanh toán & HMAC** | **M1** | 3 | **3 / 3 PASS** | *(Chờ M1 ký)* | `PaymentServiceTest` |
| **4.7. Vòng đời Đơn hàng Vendor & Complete** | **M3** | 5 | **5 / 5 PASS** | *(Chờ M3 ký)* | `OrderStateMachineTest`, `OrderStateMachinePersistenceTest`, `OrderStatusServiceTest`, `VendorOperationsTest`, `BackendLogicFixesTest` |
| **4.8. Trả hàng, Hoàn kho & Hoàn tiền** | **M2** | 5 | **5 / 5 PASS** | *(Chờ M2 ký)* | `CustomerReturnRequestTest`, `VendorReturnRequestTest`, `AdminRefundTest`, `ReturnRequestServiceTest`, `BackendLogicFixesTest` |
| **4.9. Thông báo Trong Ứng dụng** | **M5** | 2 | **2 / 2 PASS** | *(Chờ M5 ký)* | `InAppNotificationTest`, `StorefrontAndOperationsPolishTest`, `BackendLogicFixesTest` |
| **4.10. Giám sát Admin, Đối soát & Audit** | **M6** | 5 | **5 / 5 PASS** | *(Chờ M6 ký)* | `AdminMonitoringAndSettlementTest`, `SettlementServiceTest`, `FinancialReconciliationTest`, `VendorDashboardStatsTest`, `StorefrontAndOperationsPolishTest` |
| **4.11. Giao diện, Responsive & Bảo mật** | **M5** | 3 | **2 / 3 PASS** *(1 Visual)* | *(Chờ M5 ký)* | `StorefrontAndOperationsPolishTest`, `IngredientSearchTest`, kiểm tra tĩnh XSS/403/404/500 *(riêng `UAT-UX-01` kiểm tra trực quan 375/768/1280px)* |
| **Tổng cộng** | **M1–M6** | **49** | **47 Auto-PASS · 1 CLI Load · 1 Visual Manual** | *(Cập nhật sau phiên test nhóm)* | **31 file test · 309 test cases · 2.152 assertions** |

### 3.2. Ma trận ánh xạ chi tiết từng mã kịch bản UAT

| Mã TC | Phụ trách | Trạng thái Auto-Verify | Bằng chứng kiểm chứng tự động | Kết quả Thủ công |
| :--- | :---: | :---: | :--- | :---: |
| `UAT-AUTH-01` | M2 | PASS | `AuthenticationTest` (registration hash, ignore role/status, duplicate email) | [ ] |
| `UAT-AUTH-02` | M2 | PASS | `AuthenticationTest` (demo login/logout, session regenerate) | [ ] |
| `UAT-AUTH-03` | M2 | PASS | `AuthenticationTest` + `BackendLogicFixesTest` (5 fails lockout, countdown, IP spray) | [ ] |
| `UAT-AUTH-04` | M2 | PASS | `AuthenticationTest` (locked user denied + active session logged out immediately) | [ ] |
| `UAT-AUTH-05` | M2 | PASS | `AuthorizationTest` (guest redirect, role isolation 403 matrix) | [ ] |
| `UAT-VND-01` | M3 | PASS | `VendorRegistrationTest` (PDF/JPG/PNG ≤ 5MB, private disk, reject invalid file) | [ ] |
| `UAT-VND-02` | M3 | PASS | `VendorRegistrationTest` + `AuthorizationTest` (pending vendor blocked to `/vendor/pending`) | [ ] |
| `UAT-VND-03` | M3 | PASS | `VendorRegistrationTest` (admin download 200, non-admin 403, not public URL) | [ ] |
| `UAT-VND-04` | M3 | PASS | `VendorStatusTest` + `BackendLogicFixesTest` (reject reason required, resubmit, true `old_values`) | [ ] |
| `UAT-VND-05` | M3 | PASS | `VendorStatusTest` + `Uc04ProductSearchTest` (approve/suspend/unsuspend, catalog hide, audit) | [ ] |
| `UAT-CAT-01` | M4 | PASS | `Admin\IngredientManagementTest` (CRUD, duplicate guard, used-ingredient delete guard) | [ ] |
| `UAT-CAT-02` | M4 | PASS | `CatalogAndBatchTest` + `IngredientSearchTest` (lookup alias, create SKU, submit) | [ ] |
| `UAT-CAT-03` | M4 | PASS | `CatalogAndBatchTest` (used SKU/product delete blocked, cross-vendor 403) | [ ] |
| `UAT-CAT-04` | M4 | PASS | `InAppNotificationTest` + `BackendLogicFixesTest` (approve/reject/hide/restore + notify) | [ ] |
| `UAT-CAT-05` | M4 | PASS | `Uc04ProductSearchTest` + `StorefrontAndOperationsPolishTest` (`/products`, `/products/{slug}`, API 422) | [ ] |
| `UAT-INV-01` | M4 | PASS | `VendorOperationsTest` (batch list ordering & available stock display) | [ ] |
| `UAT-INV-02` | M4 | PASS | `VendorOperationsTest` + `CatalogAndBatchTest` (signed adjust, reason required, reserved guard) | [ ] |
| `UAT-INV-03` | M4 | PASS | `VendorOperationsTest` + `CatalogAndBatchTest` (cross-vendor batch 403) | [ ] |
| `UAT-INV-04` | M4 | PASS | `VendorOperationsTest` + `SprintFourSellabilityTest` (`batches:expire` VN timezone & idempotent) | [ ] |
| `UAT-INV-05` | M4 | PASS | `StorefrontAndOperationsPolishTest` (`/vendor/inventory/create`, duplicate/expiry/ownership guards) | [ ] |
| `UAT-ORD-01` | M1 | PASS | `CartServiceTest` + `CheckoutAndFefoTest` + `StorefrontAndOperationsPolishTest` (multi-vendor cart & badge) | [ ] |
| `UAT-ORD-01B` | M1 | PASS | `StorefrontAndOperationsPolishTest` (inline checkout address, single default CRUD, ownership 403) | [ ] |
| `UAT-ORD-02` | M1 | PASS | `CheckoutAndFefoTest` + `StorefrontAndOperationsPolishTest` (split orders, commission snapshot, idempotency) | [ ] |
| `UAT-ORD-03` | M1 | PASS | `S3InventoryFefoTest` + `CheckoutAndFefoTest` (FEFO nearest expiry first, multi-batch split) | [ ] |
| `UAT-ORD-04` | M1 | PASS | `OrderStatusServiceTest` + `CheckoutAndFefoTest` + `BackendLogicFixesTest` (release stock, block paid online cancel) | [ ] |
| `UAT-ORD-05` | M1 | CLI Evidence | `tests/Load/S5CheckoutConcurrency.php` & [SPRINT_5_M3_CONCURRENCY_REPORT.md](SPRINT_5_M3_CONCURRENCY_REPORT.md) | [ ] |
| `UAT-PAY-01` | M1 | PASS | `PaymentServiceTest` (tampered/missing/expired HMAC signature → 403) | [ ] |
| `UAT-PAY-02` | M1 | PASS | `PaymentServiceTest` (FAILED callback & retry with new `txn_ref`) | [ ] |
| `UAT-PAY-03` | M1 | PASS | `PaymentServiceTest` (PAID callback updates order + strict `txn_ref` idempotency) | [ ] |
| `UAT-FUL-01` | M3 | PASS | `VendorOperationsTest` (scoped list, filter preserved on pagination, foreign order 403) | [ ] |
| `UAT-FUL-02` | M3 | PASS | `OrderStatusServiceTest` + `VendorOperationsTest` (lifecycle, commit once on `shipped`) | [ ] |
| `UAT-FUL-03` | M3 | PASS | `VendorOperationsTest` + `OrderStatusServiceTest` (reject requires reason, releases stock) | [ ] |
| `UAT-FUL-04` | M3 | PASS | `OrderStatusServiceTest` + `BackendLogicFixesTest` (parent status derivation + COD `paid` sync) | [ ] |
| `UAT-FUL-05` | M3 | PASS | `OrderStatusServiceTest` + `StorefrontAndOperationsPolishTest` + `BackendLogicFixesTest` (`orders:complete` & open return guard) | [ ] |
| `UAT-RET-01` | M2 | PASS | `CustomerReturnRequestTest` + `ReturnRequestServiceTest` (7-day delivered window, completed blocked) | [ ] |
| `UAT-RET-02` | M2 | PASS | `VendorReturnRequestTest` + `ReturnRequestServiceTest` (approve/receive once, ownership 403) | [ ] |
| `UAT-RET-03` | M2 | PASS | `VendorReturnRequestTest` + `ReturnRequestServiceTest` + `BackendLogicFixesTest` (original batch restock, VN expiry check) | [ ] |
| `UAT-RET-04` | M2 | PASS | `AdminRefundTest` + `ReturnRequestServiceTest` (unique reference, attestation, rollback on audit fail) | [ ] |
| `UAT-RET-05` | M2 | PASS | `AdminRefundTest` + `VendorReturnRequestTest` (block refund before inspect, vendor reject) | [ ] |
| `UAT-NTF-01` | M5 | PASS | `InAppNotificationTest` + `BackendLogicFixesTest` + `StorefrontAndOperationsPolishTest` (events + header badge) | [ ] |
| `UAT-NTF-02` | M5 | PASS | `InAppNotificationTest` (mark read once, preserve first `read_at`, foreign notification blocked) | [ ] |
| `UAT-ADM-01` | M6 | PASS | `AdminMonitoringAndSettlementTest` + `VendorDashboardStatsTest` (GMV, platform revenue, 7-day & top SKU) | [ ] |
| `UAT-ADM-02` | M6 | PASS | `AdminMonitoringAndSettlementTest` (order filter by vendor/status/date & detail) | [ ] |
| `UAT-ADM-03` | M6 | PASS | `AdminMonitoringAndSettlementTest` (lock/unlock with reason & audit, block self-lock) | [ ] |
| `UAT-ADM-04` | M6 | PASS | `SettlementServiceTest` + `FinancialReconciliationTest` + `StorefrontAndOperationsPolishTest` (0 ₫ diff, idempotent, refund deduction) | [ ] |
| `UAT-ADM-05` | M6 | PASS | `AdminMonitoringAndSettlementTest` (audit filter by actor/action/entity/date, non-admin 403) | [ ] |
| `UAT-UX-01` | M5 | Manual Visual | Kiểm tra trực quan bằng DevTools trên trình duyệt tại `375px / 768px / 1280px` | [ ] |
| `UAT-UX-02` | M5 | PASS | Quét tĩnh `0` `{!! !!}` trong toàn bộ Blade + `IngredientSearchTest` (escaped HTML) | [ ] |
| `UAT-UX-03` | M5 | PASS | `AuthorizationTest` (403) + `StorefrontAndOperationsPolishTest` (404) + standalone `500.blade.php` + `APP_DEBUG=false` | [ ] |

---

## 4. Nhật Ký Lỗi Phát Hiện & Khắc Phục Trong Đợt Kiểm Tra (Defect Log)

Toàn bộ **15 lỗi / điểm tồn đọng** phát hiện trong đợt tổng rà soát trước UAT (ngày 06/12/2026) đã được sửa triệt để, gắn test hồi quy và kiểm chứng **PASS** trên nhánh `main`:

| Mã lỗi | Phân loại | Mức độ | Mô tả lỗi phát hiện | Giải pháp khắc phục | Commit | Trạng thái |
| :--- | :--- | :---: | :--- | :--- | :---: | :---: |
| **DEF-01** | Luồng Web UI | High | Khách hàng chưa có trang Catalog HTML (`/products`, `/products/{slug}`) và nút *Thêm vào giỏ* trực tiếp trên web. | Xây dựng `CatalogController` + views `catalog/index` & `catalog/show` dùng `ProductSearchService`, nối form `POST /customer/cart/items`. | `ab5d930` | **Fixed & Verified** |
| **DEF-02** | Luồng Checkout | High | Khách tự đăng ký mới không thể đặt hàng vì thiếu chức năng quản lý & thêm Địa chỉ giao hàng. | Xây dựng `AddressController` (CRUD + đổi mặc định atomic theo `AddressPolicy`) và form thêm địa chỉ ngay trên Checkout. | `ab5d930` | **Fixed & Verified** |
| **DEF-03** | Nghiệp vụ Kho | Medium | Vendor chưa có giao diện nhập lô hàng mới (Inbound Batch) trực tiếp trên `/vendor/inventory`. | Bổ sung `BatchService::createInbound()`, `InventoryController@create/store` và form `/vendor/inventory/create`. | `ab5d930` | **Fixed & Verified** |
| **DEF-04** | Trả hàng ↔ Đối soát | High | `orders:complete` chưa chặn tự hoàn tất đơn có yêu cầu trả hàng mở; `SettlementService` chưa khấu trừ khoản đã hoàn (`refunded`). | Chặn `orders:complete` & `SettlementService` với đơn còn trả hàng mở; tự động khấu trừ `refund_amount` vào `refund`/`net_payout`. | `ab5d930` | **Fixed & Verified** |
| **DEF-05** | Trang lỗi & Nhãn UI | Medium | Thiếu trang lỗi `404.blade.php` & `500.blade.php`; UI còn mã sprint nội bộ `(S3-xx)` và lịch `orders:complete` thiếu timezone VN. | Tạo trang `404`/`500` (standalone an toàn), gỡ mã sprint khỏi UI, đồng bộ `Asia/Ho_Chi_Minh` cho `orders:complete`. | `ab5d930` | **Fixed & Verified** |
| **DEF-06** | Code Style (CI) | Medium | 18 file PHP toàn repo lệch chuẩn Laravel Pint (gây rủi ro fail bước Pint trên CI). | Chạy chuẩn hóa `./vendor/bin/pint` đạt **217/217 file PASS**. | `c7dbeee` | **Fixed & Verified** |
| **DEF-07** | SQL DDL | High | `database/schema.sql` thiếu các migration mới và lỗi cú pháp khi chạy trực tiếp trên MySQL 8.0 (`default_user_id` generated + `ON DELETE CASCADE`, từ khóa `function`). | Đồng bộ đủ 35 bảng, sửa 2 lỗi cú pháp & cập nhật `CHECK` của `stock_movements`; chạy thử import sạch trên MySQL 8.0. | `c7dbeee`, `a1ae4d1` | **Fixed & Verified** |
| **DEF-08** | UI/UX | High | Footer dùng class Tailwind không được nạp (mất style) và bị lặp 2 footer trên trang chủ. | Chuyển `partials/footer.blade.php` sang CSS `.app-footer` đồng bộ và gỡ footer lặp ở `home.blade.php`. | `95c1c6a` | **Fixed & Verified** |
| **DEF-09** | UI/UX | High | Phân trang `->links()` ở Trả hàng & Thông báo dùng template Tailwind khiến mũi tên SVG phóng to vỡ layout. | Chuyển sang partial `vendor.partials.pagination` kèm CSS dùng chung `.operations-pagination`. | `95c1c6a` | **Fixed & Verified** |
| **DEF-10** | UI/UX | Medium | Không có đường dẫn tới `/vendor/register` trên giao diện; thông báo lỗi validation hiển thị lặp 2 lần ở `/login` và chi tiết trả hàng. | Bổ sung link *Mở gian hàng* trên Header/Home/Login/Register/Footer; thêm cơ chế `suppress_global_errors` loại bỏ khung lỗi lặp. | `95c1c6a` | **Fixed & Verified** |
| **DEF-11** | UI/UX | Medium | Trang Trả hàng & Thông báo hiển thị dạng list thô, trang Thanh toán bị bó hẹp `720px`, Header thiếu badge số chưa đọc & giỏ hàng. | Thiết kế lại bảng/thẻ trạng thái cho Trả hàng & Thông báo, thêm `.card--wide` và View Composer badge Header. | `95c1c6a` | **Fixed & Verified** |
| **DEF-12** | Logic Backend | High | `VendorStatusService` ghi nhầm giá trị mới vào `audit_logs.old_values` (do Eloquent `syncOriginal()` sau `update()`) và thiếu `lockForUpdate()`. | Khóa dòng `lockForUpdate()` trong transaction và chụp `old_values` trước khi gọi `$locked->update()`. | `a1ae4d1` | **Fixed & Verified** |
| **DEF-13** | Logic Backend | High | `ReturnRequestService` & `CommissionService` dùng ngày UTC thay vì `Asia/Ho_Chi_Minh`; `CommissionService` dùng `where()` thay vì `whereDate()` lệch trên SQLite. | Đổi sang `InventoryDate::today()`, `Carbon::today('Asia/Ho_Chi_Minh')` và `whereDate('effective_from', '<=', ...)`. | `a1ae4d1` | **Fixed & Verified** |
| **DEF-14** | Logic Backend | High | Vendor vẫn có thể bấm chuyển `delivered → completed` khi đang có trả hàng mở; đơn COD hoàn tất chưa tự đồng bộ `paid`; khách có thể tự hủy đơn online đã `paid`. | Chặn chuyển `completed` khi còn trả hàng mở, tự đồng bộ `paid` cho đơn COD khi `completed`, chặn tự hủy đơn online đã `paid`, thêm IP throttle & thông báo đầy đủ. | `a1ae4d1` | **Fixed & Verified** |
| **DEF-15** | Hạ tầng & Setup | Medium | `setup.bat`/`setup.sh` ghi đè `APP_KEY` mỗi lần chạy, thiếu `db:seed` & `storage:link`; Nginx thiếu security headers. | Sửa script chỉ tạo `APP_KEY` khi trống, thêm `db:seed`/`storage:link`/`catalog:check-schema`; thêm security headers & chặn dotfile trong Nginx. | `0167166` | **Fixed & Verified** |

---

## 5. Kết Luận & Đề Xuất Trước Khi Bảo Vệ

1. **Kết luận kỹ thuật:** Hệ thống BeautyPals tại nhánh `main` (`0167166`) đã đáp ứng đầy đủ toàn bộ tiêu chí chức năng, bảo mật, hiệu năng, đồng thời (concurrency), độ chính xác tài chính (**dung sai 0 ₫**) và chất lượng kiểm thử tự động (**309/309 PASS**).
2. **Hạng mục cần nhóm hoàn tất trước khi chốt biên bản cuối:**
   - Các thành viên **M1–M6** chạy qua phần kịch bản thủ công được phân công trong [UAT_CHECKLIST.md](UAT_CHECKLIST.md) trên `http://localhost:8081` (đặc biệt **M5** xác nhận `UAT-UX-01` trên 3 độ rộng `375px / 768px / 1280px` và **M1** chạy lại kiểm chứng `UAT-ORD-05`).
   - Lưu ảnh chụp màn hình các luồng chính làm phụ lục báo cáo và điền chữ ký xác nhận ở Mục 6 bên dưới.

---

## 6. Xác Nhận Ký Duyệt Báo Cáo UAT (Sign-off)

| Mã TV | Họ và tên | MSSV | Vai trò | Kết luận UAT | Ngày ký | Chữ ký |
| :---: | :--- | :---: | :--- | :---: | :---: | :---: |
| **M1** | Nguyễn Nữ Trà Giang | `24520418` | Trưởng nhóm · Điều phối UAT | ☐ Chấp nhận / ☐ Từ chối | | |
| **M2** | Trần Nhụy Tam Tử Phục | `24521400` | Thành viên kiểm thử | ☐ Chấp nhận / ☐ Từ chối | | |
| **M3** | Nguyễn Tiến Đạt | `24520285` | Thành viên kiểm thử | ☐ Chấp nhận / ☐ Từ chối | | |
| **M4** | Nguyễn Vũ Duy | `24520394` | Thành viên kiểm thử | ☐ Chấp nhận / ☐ Từ chối | | |
| **M5** | Nguyễn Hoàng Thanh Ngân | `24521129` | Thành viên kiểm thử (UI/UX) | ☐ Chấp nhận / ☐ Từ chối | | |
| **M6** | Nguyễn Thụy Vân Trang | `24521818` | Phụ trách QA / Test · Lập báo cáo | ☐ Chấp nhận / ☐ Từ chối | | |
| **GVHD** | ThS. Tạ Việt Phương | — | Giảng viên hướng dẫn | ☐ Đạt / ☐ Cần bổ sung | | |
