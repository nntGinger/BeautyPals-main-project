# Báo Cáo Kết Quả Kiểm Thử Chấp Nhận Người Dùng (UAT) — BeautyPals

> **Môn học:** Phát triển ứng dụng Web (IS207) — Nhóm 8<br>
> **Đề tài:** Sàn Thương Mại Điện Tử Mỹ Phẩm Đa Nhà Bán BeautyPals<br>
> **Giảng viên hướng dẫn:** ThS. Tạ Việt Phương<br>
> **Bản kiểm thử:** `main` tại `8cb85e1`. Mốc tiền-UAT `0167166`.<br>
> **Môi trường kiểm thử:** Docker Compose. Đợt 09/12 dùng PHP 8.4.27, MySQL 8.0.46 và SQLite in-memory cho PHPUnit.<br>
> **Tài liệu kịch bản chi tiết:** [UAT_CHECKLIST.md](UAT_CHECKLIST.md)<br>
> **Ngày cập nhật:** 09/12/2026

---

## 1. Tóm Tắt Điều Hành (Executive Summary)

Ma trận [49 ca UAT](UAT_CHECKLIST.md) ghi nhận 47 ca có Auto-PASS theo báo cáo tiền-UAT tại `0167166`. Đợt 09/12 trên `8cb85e1` xác nhận **5/5 ca M6 đạt trên trình duyệt** và **`UAT-ORD-05` đạt kiểm thử CLI với tồn khả dụng 1**.

**Trạng thái hồ sơ:** Chờ ký duyệt. Còn **44 ca chờ M1–M5 xác nhận**, bao gồm ca CLI đã có bằng chứng và ca `UAT-UX-01` đang chờ ảnh ở ba độ rộng. Có **2 mục đang mở** ở mức Low và Medium, xem mục 4.2.

---

## 2. Kết Quả Kiểm Chứng Kỹ Thuật & Tự Động (Technical Baseline)

Bảng dưới lưu kết quả tiền-UAT tại `0167166`. Kết quả kiểm chứng bổ sung tại `8cb85e1` ở mục 3.3.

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

> **Mốc bằng chứng:** Cột Auto-Verify ghi kết quả tiền-UAT tại `0167166`. Kết quả chạy ngày 09/12 ghi riêng ở cột xác nhận và mục 3.3.

### 3.1. Bảng tổng hợp theo 11 nhóm kiểm thử

| Nhóm kiểm thử | Phụ trách | Tổng TC | Auto-Verified (PHPUnit/CLI) | UAT Thủ công (PASS / FAIL) | Bộ kiểm thử tự động chứng minh chính |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **4.1. Xác thực & RBAC** | **M2** | 5 | **5 / 5 PASS** | Chờ M2 xác nhận | `AuthenticationTest`, `AuthorizationTest`, `BackendLogicFixesTest` |
| **4.2. Đăng ký & Kiểm duyệt Vendor** | **M3** | 5 | **5 / 5 PASS** | Chờ M3 xác nhận | `VendorRegistrationTest`, `VendorStatusTest`, `BackendLogicFixesTest` |
| **4.3. INCI, Sản phẩm & Catalog** | **M4** | 5 | **5 / 5 PASS** | Chờ M4 xác nhận | `IngredientManagementTest`, `IngredientSearchTest`, `CatalogAndBatchTest`, `Uc04ProductSearchTest`, `StorefrontAndOperationsPolishTest` |
| **4.4. Tồn kho theo Lô, Nhập lô & Hết hạn** | **M4** | 5 | **5 / 5 PASS** | Chờ M4 xác nhận | `VendorOperationsTest`, `CatalogAndBatchTest`, `SprintFourSellabilityTest`, `StorefrontAndOperationsPolishTest` |
| **4.5. Giỏ hàng, Địa chỉ, COD, FEFO & Hủy đơn** | **M1** | 6 | **5 / 6 Auto-PASS**, 1 CLI PASS ngày 09/12 | Chờ M1 xác nhận | `CartServiceTest`, `CheckoutAndFefoTest`, `S3InventoryFefoTest`, `StorefrontAndOperationsPolishTest`, `BackendLogicFixesTest`, `tests/Load/S5CheckoutConcurrency.php` |
| **4.6. Mô phỏng Thanh toán & HMAC** | **M1** | 3 | **3 / 3 PASS** | Chờ M1 xác nhận | `PaymentServiceTest` |
| **4.7. Vòng đời Đơn hàng Vendor & Complete** | **M3** | 5 | **5 / 5 PASS** | Chờ M3 xác nhận | `OrderStateMachineTest`, `OrderStateMachinePersistenceTest`, `OrderStatusServiceTest`, `VendorOperationsTest`, `BackendLogicFixesTest` |
| **4.8. Trả hàng, Hoàn kho & Hoàn tiền** | **M2** | 5 | **5 / 5 PASS** | Chờ M2 xác nhận | `CustomerReturnRequestTest`, `VendorReturnRequestTest`, `AdminRefundTest`, `ReturnRequestServiceTest`, `BackendLogicFixesTest` |
| **4.9. Thông báo Trong Ứng dụng** | **M5** | 2 | **2 / 2 PASS** | Chờ M5 xác nhận | `InAppNotificationTest`, `StorefrontAndOperationsPolishTest`, `BackendLogicFixesTest` |
| **4.10. Giám sát Admin, Đối soát & Audit** | **M6** | 5 | **5 / 5 PASS** | 5/5 PASS · 09/12 | `AdminMonitoringAndSettlementTest`, `SettlementServiceTest`, `FinancialReconciliationTest`, `VendorDashboardStatsTest`, `StorefrontAndOperationsPolishTest` |
| **4.11. Giao diện, Responsive & Bảo mật** | **M5** | 3 | **2 / 3 PASS** *(1 Visual)* | Chờ M5 xác nhận | `StorefrontAndOperationsPolishTest`, `IngredientSearchTest`, kiểm tra tĩnh XSS/403/404/500 *(riêng `UAT-UX-01` kiểm tra trực quan 375/768/1280px)* |
| **Tổng cộng** | **M1–M6** | **49** | **47 Auto-PASS · 1 CLI PASS · 1 trực quan đang chờ** | **5 PASS thủ công · 44 chờ xác nhận** | **31 file test · 309 test cases · 2.152 assertions** |

### 3.2. Ma trận ánh xạ chi tiết từng mã kịch bản UAT

| Mã TC | Phụ trách | Trạng thái Auto-Verify | Bằng chứng kiểm chứng tự động | Kết quả Thủ công |
| :--- | :---: | :---: | :--- | :---: |
| `UAT-AUTH-01` | M2 | PASS | `AuthenticationTest` (registration hash, ignore role/status, duplicate email) | Chờ M2 xác nhận |
| `UAT-AUTH-02` | M2 | PASS | `AuthenticationTest` (demo login/logout, session regenerate) | Chờ M2 xác nhận |
| `UAT-AUTH-03` | M2 | PASS | `AuthenticationTest` + `BackendLogicFixesTest` (5 fails lockout, countdown, IP spray) | Chờ M2 xác nhận |
| `UAT-AUTH-04` | M2 | PASS | `AuthenticationTest` (locked user denied + active session logged out immediately) | Chờ M2 xác nhận |
| `UAT-AUTH-05` | M2 | PASS | `AuthorizationTest` (guest redirect, role isolation 403 matrix) | Chờ M2 xác nhận |
| `UAT-VND-01` | M3 | PASS | `VendorRegistrationTest` (PDF/JPG/PNG ≤ 5MB, private disk, reject invalid file) | Chờ M3 xác nhận |
| `UAT-VND-02` | M3 | PASS | `VendorRegistrationTest` + `AuthorizationTest` (pending vendor blocked to `/vendor/pending`) | Chờ M3 xác nhận |
| `UAT-VND-03` | M3 | PASS | `VendorRegistrationTest` (admin download 200, non-admin 403, not public URL) | Chờ M3 xác nhận |
| `UAT-VND-04` | M3 | PASS | `VendorStatusTest` + `BackendLogicFixesTest` (reject reason required, resubmit, true `old_values`) | Chờ M3 xác nhận |
| `UAT-VND-05` | M3 | PASS | `VendorStatusTest` + `Uc04ProductSearchTest` (approve/suspend/unsuspend, catalog hide, audit) | Chờ M3 xác nhận |
| `UAT-CAT-01` | M4 | PASS | `Admin\IngredientManagementTest` (CRUD, duplicate guard, used-ingredient delete guard) | Chờ M4 xác nhận |
| `UAT-CAT-02` | M4 | PASS | `CatalogAndBatchTest` + `IngredientSearchTest` (lookup alias, create SKU, submit) | Chờ M4 xác nhận |
| `UAT-CAT-03` | M4 | PASS | `CatalogAndBatchTest` (used SKU/product delete blocked, cross-vendor 403) | Chờ M4 xác nhận |
| `UAT-CAT-04` | M4 | PASS | `InAppNotificationTest` + `BackendLogicFixesTest` (approve/reject/hide/restore + notify) | Chờ M4 xác nhận |
| `UAT-CAT-05` | M4 | PASS | `Uc04ProductSearchTest` + `StorefrontAndOperationsPolishTest` (`/products`, `/products/{slug}`, API 422) | Chờ M4 xác nhận |
| `UAT-INV-01` | M4 | PASS | `VendorOperationsTest` (batch list ordering & available stock display) | Chờ M4 xác nhận |
| `UAT-INV-02` | M4 | PASS | `VendorOperationsTest` + `CatalogAndBatchTest` (signed adjust, reason required, reserved guard) | Chờ M4 xác nhận |
| `UAT-INV-03` | M4 | PASS | `VendorOperationsTest` + `CatalogAndBatchTest` (cross-vendor batch 403) | Chờ M4 xác nhận |
| `UAT-INV-04` | M4 | PASS | `VendorOperationsTest` + `SprintFourSellabilityTest` (`batches:expire` VN timezone & idempotent) | Chờ M4 xác nhận |
| `UAT-INV-05` | M4 | PASS | `StorefrontAndOperationsPolishTest` (`/vendor/inventory/create`, duplicate/expiry/ownership guards) | Chờ M4 xác nhận |
| `UAT-ORD-01` | M1 | PASS | `CartServiceTest` + `CheckoutAndFefoTest` + `StorefrontAndOperationsPolishTest` (multi-vendor cart & badge) | Chờ M1 xác nhận |
| `UAT-ORD-01B` | M1 | PASS | `StorefrontAndOperationsPolishTest` (inline checkout address, single default CRUD, ownership 403) | Chờ M1 xác nhận |
| `UAT-ORD-02` | M1 | PASS | `CheckoutAndFefoTest` + `StorefrontAndOperationsPolishTest` (split orders, commission snapshot, idempotency) | Chờ M1 xác nhận |
| `UAT-ORD-03` | M1 | PASS | `S3InventoryFefoTest` + `CheckoutAndFefoTest` (FEFO nearest expiry first, multi-batch split) | Chờ M1 xác nhận |
| `UAT-ORD-04` | M1 | PASS | `OrderStatusServiceTest` + `CheckoutAndFefoTest` + `BackendLogicFixesTest` (release stock, block paid online cancel) | Chờ M1 xác nhận |
| `UAT-ORD-05` | M1 | CLI PASS · tồn 1 | 20 worker, 1 thành công, 19 hết hàng, 0 lỗi. Xem mục 3.3. | Chờ M1 xác nhận (CLI) |
| `UAT-PAY-01` | M1 | PASS | `PaymentServiceTest` (tampered/missing/expired HMAC signature → 403) | Chờ M1 xác nhận |
| `UAT-PAY-02` | M1 | PASS | `PaymentServiceTest` (FAILED callback & retry with new `txn_ref`) | Chờ M1 xác nhận |
| `UAT-PAY-03` | M1 | PASS | `PaymentServiceTest` (PAID callback updates order + strict `txn_ref` idempotency) | Chờ M1 xác nhận |
| `UAT-FUL-01` | M3 | PASS | `VendorOperationsTest` (scoped list, filter preserved on pagination, foreign order 403) | Chờ M3 xác nhận |
| `UAT-FUL-02` | M3 | PASS | `OrderStatusServiceTest` + `VendorOperationsTest` (lifecycle, commit once on `shipped`) | Chờ M3 xác nhận |
| `UAT-FUL-03` | M3 | PASS | `VendorOperationsTest` + `OrderStatusServiceTest` (reject requires reason, releases stock) | Chờ M3 xác nhận |
| `UAT-FUL-04` | M3 | PASS | `OrderStatusServiceTest` + `BackendLogicFixesTest` (parent status derivation + COD `paid` sync) | Chờ M3 xác nhận |
| `UAT-FUL-05` | M3 | PASS | `OrderStatusServiceTest` + `StorefrontAndOperationsPolishTest` + `BackendLogicFixesTest` (`orders:complete` & open return guard) | Chờ M3 xác nhận |
| `UAT-RET-01` | M2 | PASS | `CustomerReturnRequestTest` + `ReturnRequestServiceTest` (7-day delivered window, completed blocked) | Chờ M2 xác nhận |
| `UAT-RET-02` | M2 | PASS | `VendorReturnRequestTest` + `ReturnRequestServiceTest` (approve/receive once, ownership 403) | Chờ M2 xác nhận |
| `UAT-RET-03` | M2 | PASS | `VendorReturnRequestTest` + `ReturnRequestServiceTest` + `BackendLogicFixesTest` (original batch restock, VN expiry check) | Chờ M2 xác nhận |
| `UAT-RET-04` | M2 | PASS | `AdminRefundTest` + `ReturnRequestServiceTest` (unique reference, attestation, rollback on audit fail) | Chờ M2 xác nhận |
| `UAT-RET-05` | M2 | PASS | `AdminRefundTest` + `VendorReturnRequestTest` (block refund before inspect, vendor reject) | Chờ M2 xác nhận |
| `UAT-NTF-01` | M5 | PASS | `InAppNotificationTest` + `BackendLogicFixesTest` + `StorefrontAndOperationsPolishTest` (events + header badge) | Chờ M5 xác nhận |
| `UAT-NTF-02` | M5 | PASS | `InAppNotificationTest` (mark read once, preserve first `read_at`, foreign notification blocked) | Chờ M5 xác nhận |
| `UAT-ADM-01` | M6 | PASS | `AdminMonitoringAndSettlementTest` + `VendorDashboardStatsTest` (GMV, platform revenue, 7-day & top SKU) | PASS · 09/12 |
| `UAT-ADM-02` | M6 | PASS | `AdminMonitoringAndSettlementTest` (order filter by vendor/status/date & detail) | PASS · 09/12 |
| `UAT-ADM-03` | M6 | PASS | `AdminMonitoringAndSettlementTest` (lock/unlock with reason & audit, block self-lock) | PASS · 09/12 |
| `UAT-ADM-04` | M6 | PASS | `SettlementServiceTest` + `FinancialReconciliationTest` + `StorefrontAndOperationsPolishTest` (0 ₫ diff, idempotent, refund deduction) | PASS · 09/12 |
| `UAT-ADM-05` | M6 | PASS | `AdminMonitoringAndSettlementTest` (audit filter by actor/action/entity/date, non-admin 403) | PASS · 09/12 |
| `UAT-UX-01` | M5 | Manual Visual | Kiểm tra trực quan bằng DevTools trên trình duyệt tại `375px / 768px / 1280px` | Chờ M5 xác nhận |
| `UAT-UX-02` | M5 | PASS | Quét tĩnh `0` `{!! !!}` trong toàn bộ Blade + `IngredientSearchTest` (escaped HTML) | Chờ M5 xác nhận |
| `UAT-UX-03` | M5 | PASS | `AuthorizationTest` (403) + `StorefrontAndOperationsPolishTest` (404) + standalone `500.blade.php` + `APP_DEBUG=false` | Chờ M5 xác nhận |


### 3.3. Minh chứng đợt 09/12/2026

Phiên chạy tại `8cb85e1`. M6 dùng trình duyệt với Nginx, PHP 8.4.27 và MySQL 8.0.46 trên DB UAT riêng. Ba bộ PHPUnit của M6 chạy với SQLite in-memory và đạt **20 ca, 182 assertions, 0 lỗi**.

| Bộ PHPUnit | Ca đạt | Assertions |
| --- | ---: | ---: |
| `AdminMonitoringAndSettlementTest` | 5 | 85 |
| `SettlementServiceTest` | 5 | 60 |
| `FinancialReconciliationTest` | 10 | 37 |

| Ca thủ công | Kết quả | Quan sát chính |
| --- | :---: | --- |
| `UAT-ADM-01` | PASS | GMV 2.470.000 ₫, hoa hồng 247.000 ₫ và dashboard từng gian hàng khớp dữ liệu. |
| `UAT-ADM-02` | PASS | Đúng bộ lọc, trang 2 giữ tham số, chi tiết có khách hàng, SKU, lô và timeline. |
| `UAT-ADM-03` | PASS | Tìm đúng tài khoản. Trạng thái Active → Locked → Active, có lý do và audit. |
| `UAT-ADM-04` | PASS | Thực trả 657.000 ₫. Chốt lại giữ một dòng, có thông báo chi trả và HTTP 403 khi mở kỳ của Vendor khác. |
| `UAT-ADM-05` | PASS | Đủ sự kiện và giá trị cũ/mới. Vendor và Customer nhận HTTP 403. |

- **Đối soát.** Kỳ 01–09/12 gồm duy nhất `VO-2026-1001-A`, doanh số 730.000 ₫, hoa hồng 73.000 ₫, hoàn tiền 0 ₫, thực trả 657.000 ₫. Kỳ thử của Vendor 2 khấu trừ 100.000 ₫ hoàn tiền, còn 80.000 ₫ thực trả và loại kiện đang có yêu cầu trả hàng mở.
- **Phân trang.** Bộ lọc Vendor, trạng thái và hai ngày được giữ khi chuyển từ 15 dòng ở trang 1 sang 1 dòng ở trang 2.
- **`UAT-ORD-05`.** Một bản sao của [harness gốc](../tests/Load/S5CheckoutConcurrency.php) dùng tồn 1 và fixture tương ứng trong DB MySQL riêng. 20 PHP worker có 20 kết nối độc lập. Kết quả 1 đơn thành công, 19 yêu cầu hết hàng, 0 lỗi hệ thống. Cuối ca có 1 đơn, 1 thanh toán, 1 phân bổ giữ chỗ, tồn thực 1 và tồn giữ 1. [Báo cáo Sprint 5](SPRINT_5_M3_CONCURRENCY_REPORT.md) ghi lần chạy cũ với tồn 5.

---

## 4. Nhật Ký Lỗi Phát Hiện & Khắc Phục Trong Đợt Kiểm Tra (Defect Log)

### 4.1. Lỗi đã xử lý trong đợt tiền-UAT

Báo cáo tiền-UAT ngày 06/12 ghi 15 lỗi đã sửa và kiểm chứng trên nhánh `main`.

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


### 4.2. Các mục đang mở ngày 09/12/2026

| Mã | Ca | Mức độ | Tái hiện và kết quả | Phụ trách đề xuất | Trạng thái |
| --- | --- | :---: | --- | --- | --- |
| `UAT-M6-01` | `UAT-ADM-05` | Low | Trên trang chi tiết Vendor, duyệt hoặc khóa gian hàng demo. Thông báo thành công xuất hiện hai lần. Trạng thái và audit được ghi đúng. | M3 · Đạt | Mở. Chạy lại hai thao tác sau khi có bản sửa, kiểm tra mỗi thao tác hiện một thông báo. |
| `UAT-M6-02` | `UAT-ORD-05` | Medium | Seeder và harness gốc cố định tồn 5. Khi dùng fixture tồn 1, harness gốc từ chối đầu vào. Lần chạy dùng bản sao tồn 1 đã PASS. | M1 · Giang | Mở. Chạy lại lệnh chính thức sau khi harness và fixture hỗ trợ tồn 1. |

---

## 5. Kết Luận & Chuẩn Bị Ký Duyệt

M6 đã có minh chứng cho toàn bộ 5 ca được giao. Kết luận nghiệm thu của nhóm đang chờ **44 xác nhận** từ M1–M5. M1 đối chiếu kết quả CLI `UAT-ORD-05`. M5 bổ sung kết quả `UAT-UX-01` và ảnh tại 375, 768, 1280 px. Các thành viên ghi kết quả và minh chứng theo mã ca trước khi nhóm chốt biên bản. Các chữ ký và ngày ký do người có tên trong bảng điền.

### 5.1. Hiện trạng Sprint 6 trên `main` tại `8cb85e1`

| Mã | Trạng thái đối chiếu |
| --- | --- |
| `S4-06` | Đã tích hợp trả hàng và hoàn tiền. Hoàn kho đúng lô tại bước kiểm tra hàng trả. Đối soát loại kiện có yêu cầu mở và khấu trừ khoản đã hoàn. |
| `S4-07` | Đã tích hợp thông báo trong ứng dụng. Thông báo đối soát được gửi khi chuyển kỳ sang `paid`. |
| `S5-04` | Đã tích hợp bốn chỉ mục trên `products`, `skus`, `batches`, `vendor_orders`. [Benchmark MySQL Sprint 5](SPRINT_5_M2_CATALOG_INVENTORY.md) ghi kết quả. |
| `S4-01` | Có bảng `vouchers` và `voucher_redemptions`. Luồng áp mã tại checkout và phạm vi theo Vendor thuộc phần phát triển tiếp. |
| `S4-03` | Có bảng `reviews`, ràng buộc duy nhất theo dòng hàng, model và policy khung. Kiểm tra quyền sở hữu đơn, trạng thái giao hàng và giao diện đánh giá thuộc phần phát triển tiếp. |
| `S4-04` | Có bảng `wishlists` với khóa ghép. Luồng thêm, bỏ và giao diện danh sách yêu thích thuộc phần phát triển tiếp. |

---

## 6. Xác Nhận Ký Duyệt Báo Cáo UAT (Sign-off)

**Chờ ký duyệt của nhóm.** Kết quả kiểm thử M6 đã được ghi nhận trong mục 3.3.

| Mã TV | Họ và tên | MSSV | Vai trò | Kết luận UAT | Ngày ký | Chữ ký |
| :---: | :--- | :---: | :--- | :---: | :---: | :---: |
| **M1** | Nguyễn Nữ Trà Giang | `24520418` | Trưởng nhóm · Điều phối UAT | ☐ Chấp nhận / ☐ Từ chối | | |
| **M2** | Trần Nhụy Tam Tử Phục | `24521400` | Thành viên kiểm thử | ☐ Chấp nhận / ☐ Từ chối | | |
| **M3** | Nguyễn Tiến Đạt | `24520285` | Thành viên kiểm thử | ☐ Chấp nhận / ☐ Từ chối | | |
| **M4** | Nguyễn Vũ Duy | `24520394` | Thành viên kiểm thử | ☐ Chấp nhận / ☐ Từ chối | | |
| **M5** | Nguyễn Hoàng Thanh Ngân | `24521129` | Thành viên kiểm thử (UI/UX) | ☐ Chấp nhận / ☐ Từ chối | | |
| **M6** | Nguyễn Thụy Vân Trang | `24521818` | Phụ trách QA / Test · Lập báo cáo | ☐ Chấp nhận / ☐ Từ chối | | |
| **GVHD** | ThS. Tạ Việt Phương | — | Giảng viên hướng dẫn | ☐ Đạt / ☐ Cần bổ sung | | |
