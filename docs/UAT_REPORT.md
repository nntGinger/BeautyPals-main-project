# Báo Cáo Kết Quả Kiểm Thử Chấp Nhận Người Dùng (UAT) — BeautyPals

> **Môn học:** Phát triển ứng dụng Web (IS207) — Nhóm 8<br>
> **Đề tài:** Sàn Thương Mại Điện Tử Mỹ Phẩm Đa Nhà Bán BeautyPals<br>
> **Giảng viên hướng dẫn:** ThS. Tạ Việt Phương<br>
> **Phiên bản nghiệm thu:** Nhánh `main` tại `cb9a676` — cập nhật đợt hoàn thiện UI/UX, tính năng mở rộng & sửa lỗi ưu tiên P0 (12/12/2026)<br>
> **Môi trường kiểm thử:** Docker Compose (Nginx Alpine + PHP 8.4-FPM + MySQL 8.0 · `http://localhost:8081`)<br>
> **Tài liệu kịch bản & phân công chi tiết:** [UAT_CHECKLIST.md](UAT_CHECKLIST.md)<br>
> **Ngày cập nhật báo cáo:** 12/12/2026

---

## 1. Tóm Tắt Điều Hành (Executive Summary)

Đợt rà soát và kiểm chứng tiền-UAT / UAT mới nhất trên nhánh `main` (ngày **12/12/2026**) đã mở rộng phạm vi kiểm thử lên **58 kịch bản UAT** (12 nhóm chức năng) và bổ sung **6 gói Review Frontend song song (`FE-1` → `FE-6`)** phủ trọn **67 màn hình/partial Blade** không chồng chéo và không phải chờ nhau.

### Kết quả nổi bật
- **Kiểm thử tự động (PHPUnit):** **343 / 343 tests PASS (2.812 assertions, 0 failed)** trên **33 file test** (tăng thêm **34 test mới** so với mốc 309 tests ngày 06/12/2026, phủ trọn Đánh giá, Wishlist, Public Storefront, Quên mật khẩu, Voucher, Thanh toán online mô phỏng, Search Suggest, INCI/Alias search, Mua ngay tách giỏ & chọn món thanh toán, Pop-up phân loại SKU, hoàn lượt voucher khi Vendor từ chối, cảnh báo lô cận hạn FEFO, xuất CSV đối soát và E2E).
- **Độ phủ kiểm chứng kịch bản UAT:** **56 / 58 kịch bản UAT** đã được chứng minh trực tiếp bằng bộ test tự động HTTP/Service (`Auto-Verified PASS`); **2 kịch bản đặc thù** gồm kiểm thử tải đồng thời CLI (`UAT-ORD-05` — có báo cáo riêng tại [SPRINT_5_M3_CONCURRENCY_REPORT.md](SPRINT_5_M3_CONCURRENCY_REPORT.md)) và kiểm thử trực quan responsive đa độ rộng (`UAT-UX-01` — chia đều 6 gói `FE-1` → `FE-6` cho **M1–M6** chạy song song trên trình duyệt `375px / 768px / 1280px`).
- **Xử lý lỗi & hoàn thiện trong đợt 06–07/12/2026:** Khắc phục dứt điểm **19 lỗi/tồn đọng thực tế** (`DEF-01` → `DEF-19`), bao gồm toàn bộ 4 hạng mục ưu tiên P0 (đồng bộ tìm kiếm hoạt chất INCI/Alias, tách riêng luồng `Mua ngay` + checkbox chọn món giỏ hàng, hoàn lượt Voucher khi toàn bộ đơn con bị từ chối, đồng nhất thẻ sản phẩm 2 nút + pop-up phân loại trên toàn sàn và thêm `Mua ngay` ở PDP). Hiện **0 lỗi Blocker/High** còn mở.
- **Đánh giá sẵn sàng:** **SẴN SÀNG (GO)** cho phiên review frontend song song & ký duyệt UAT thủ công cuối cùng của nhóm (M1–M6).

---

## 2. Kết Quả Kiểm Chứng Kỹ Thuật & Tự Động (Technical Baseline — 12/12/2026)

| Hạng mục kiểm chứng | Lệnh / Công cụ thực thi | Môi trường | Kết quả | Chi tiết đo được |
| :--- | :--- | :--- | :---: | :--- |
| **Toàn bộ PHPUnit Suite** | `php artisan test` | PHP 8.5.12 · SQLite `:memory:` | **PASS** | `343 passed (2.812 assertions), 0 failed` (`33` file test) |
| **PHPUnit trên MySQL 8.0 (Baseline Sprint 5)** | `php artisan test` (trên DB test tạm MySQL) | Docker PHP 8.4 · MySQL 8.0 | **PASS** | `108` core tests & `302` full baseline tests PASS (`0` failed) |
| **Chuẩn hóa mã nguồn (Code Style)** | `php vendor/bin/pint --test` | PHP 8.4 | **PASS** | `result: passed`, `0` lỗi chuẩn PSR-12/Laravel |
| **Kiểm tra cú pháp JavaScript** | `node --check public/js/*.js` | Node.js | **PASS** | `0` lỗi cú pháp (`cart-ajax.js`, `quick-buy-modal.js`, `search-suggest.js`, `wishlist-toggle.js`, `form-guard.js`) |
| **Biên dịch Blade & Whitespace Check** | `php artisan view:cache`, `view:clear`, `git diff --check` | PHP 8.4 | **PASS** | `0` lỗi cú pháp trên toàn bộ **67 file Blade** |
| **Migration, Schema & Routes** | `php artisan migrate`, `route:list`, `catalog:check-schema` | Docker MySQL 8.0 · PHP 8.4 | **PASS** | **15 migrations** (gồm migration địa chỉ hậu sáp nhập), **124 routes**, lược đồ Catalog hợp lệ |
| **Kiểm tra Live Storefront (HTTP 200)** | HTTP probe `/`, `/products`, `/products?q=Niacinamide`, `/stores/1`, PDP, CSS/JS | Docker `http://localhost:8081` | **PASS** | Toàn bộ trả về **HTTP 200**; render đủ 2 nút, pop-up phân loại và tìm kiếm INCI |
| **Lịch tác vụ nền (Scheduler)** | `php artisan schedule:list`, `batches:expire`, `orders:complete` | Docker PHP 8.4 | **PASS** | Đồng bộ `00:00` `Asia/Ho_Chi_Minh` (`0 17 * * *` UTC) |
| **Cấu hình Nginx & Bảo mật HTTP** | `nginx -t` + quét tĩnh Blade | Docker Nginx Alpine | **PASS** | Bật `X-Frame-Options`, `nosniff`, `Referrer-Policy`, chặn dotfile; không dùng `<svg>` trong Admin Shell |

---

## 3. Tổng Hợp Kết Quả 58 Kịch Bản UAT & 6 Gói Review Frontend

> **Lưu ý minh bạch:** Cột **Kiểm chứng tự động** phản ánh kết quả chạy thực tế bằng bộ test tự động HTTP/Service ngày 12/12/2026. Cột **UAT Thủ công (Trình duyệt)** để các thành viên `M1–M6` điền kết quả sau khi thực hiện bấm thử trực tiếp trên `http://localhost:8081`.

### 3.1. Theo dõi tiến độ 6 gói Review Frontend Song Song *(Không chồng chéo · Không chờ nhau)*

| Gói FE | Phụ trách | Phạm vi độc quyền | Tài khoản độc lập | 375px | 768px | 1280px | Kết luận |
| :---: | :--- | :--- | :--- | :---: | :---: | :---: | :---: |
| **FE-1** | **M1 — Nguyễn Nữ Trà Giang** | Trang chủ `/`, Header 3 tầng, Dropdown, Search Suggest, Footer, 403/404/500, `/sitemap.xml` | Guest *(chỉ đọc)* | [ ] | [ ] | [ ] | *(Chờ M1)* |
| **FE-2** | **M2 — Trần Nhụy Tam Tử Phục** | Auth (`/login`, `/register`, `/forgot-password`, `/reset-password`), `/customer`, Địa chỉ mới `/customer/addresses`, `/customer/wishlist` | Tự đăng ký (`fe-m2@...`) | [ ] | [ ] | [ ] | *(Chờ M2)* |
| **FE-3** | **M3 — Nguyễn Tiến Đạt** | `/products`, `/stores/1..2`, `/products/{slug}`, thẻ 2 nút & Pop-up phân loại `#bp-quick-buy-modal` | Guest + tự đăng ký (`fe-m3@...`) | [ ] | [ ] | [ ] | *(Chờ M3)* |
| **FE-4** | **M4 — Nguyễn Vũ Duy** | `/customer/cart` *(checkbox)*, `/customer/checkout` *(voucher + 4 PTTT)*, Payment Gateway, `/customer/orders`, Returns & Notifications khách | `customer@beautypals.test` | [ ] | [ ] | [ ] | *(Chờ M4)* |
| **FE-5** | **M5 — Nguyễn Hoàng Thanh Ngân** | Toàn bộ Vendor Portal (`/vendor/register`, `pending`, Dashboard + cảnh báo FEFO, Products, Inventory, Orders, Returns, Settlements + CSV) | `vendor@beautypals.test` *(+ pending/rejected)* | [ ] | [ ] | [ ] | *(Chờ M5)* |
| **FE-6** | **M6 — Nguyễn Thụy Vân Trang** | Admin Sidebar Shell & 10 phân hệ quản trị (`/admin`, Products, Ingredients, Reviews, Vendors, Users, Orders, Refunds, Settlements, Audit) | `admin@beautypals.test` | [ ] | [ ] | [ ] | *(Chờ M6)* |

### 3.2. Bảng tổng hợp theo 12 nhóm kiểm thử nghiệp vụ (58 TC)

| Nhóm kiểm thử | Phụ trách | Tổng TC | Auto-Verified (PHPUnit/CLI) | UAT Thủ công (PASS / FAIL) | Bộ kiểm thử tự động chứng minh chính |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **4.1. Xác thực, Quên mật khẩu & RBAC** | **M2** | 6 | **6 / 6 PASS** | *(Chờ M2 ký)* | `AuthenticationTest`, `AuthorizationTest`, `PasswordResetAndVoucherCheckoutTest`, `BackendLogicFixesTest` |
| **4.2. Đăng ký & Kiểm duyệt Vendor** | **M3** | 5 | **5 / 5 PASS** | *(Chờ M3 ký)* | `VendorRegistrationTest`, `VendorStatusTest`, `BackendLogicFixesTest` |
| **4.3. INCI, Sản phẩm, Catalog, Storefront & Pop-up** | **M4** | 7 | **7 / 7 PASS** | *(Chờ M4 ký)* | `IngredientManagementTest`, `IngredientSearchTest`, `CatalogAndBatchTest`, `Uc04ProductSearchTest`, `WishlistAndStoreTest`, `SearchSuggestAndAjaxCartTest`, `P0PriorityImprovementsTest` |
| **4.4. Tồn kho theo Lô, Nhập lô & Hết hạn** | **M4** | 5 | **5 / 5 PASS** | *(Chờ M4 ký)* | `VendorOperationsTest`, `CatalogAndBatchTest`, `SprintFourSellabilityTest`, `OperationsEnhancementTest`, `StorefrontAndOperationsPolishTest` |
| **4.5. Giỏ hàng, Địa chỉ mới, Chọn món, Mua ngay & Voucher** | **M1** | 8 | **7 / 8 PASS** *(1 CLI)* | *(Chờ M1 ký)* | `CartServiceTest`, `CheckoutAndFefoTest`, `S3InventoryFefoTest`, `PasswordResetAndVoucherCheckoutTest`, `SearchSuggestAndAjaxCartTest`, `P0PriorityImprovementsTest`, `EndToEndPurchaseFlowTest`, `S5CheckoutConcurrency.php` |
| **4.6. Mô phỏng Thanh toán & HMAC** | **M1** | 4 | **4 / 4 PASS** | *(Chờ M1 ký)* | `PaymentServiceTest`, `PasswordResetAndVoucherCheckoutTest` |
| **4.7. Vòng đời Đơn hàng Vendor, Email & Complete** | **M3** | 5 | **5 / 5 PASS** | *(Chờ M3 ký)* | `OrderStateMachineTest`, `OrderStateMachinePersistenceTest`, `OrderStatusServiceTest`, `OperationsEnhancementTest`, `P0PriorityImprovementsTest` |
| **4.8. Trả hàng, Hoàn kho & Hoàn tiền** | **M2** | 5 | **5 / 5 PASS** | *(Chờ M2 ký)* | `CustomerReturnRequestTest`, `VendorReturnRequestTest`, `AdminRefundTest`, `ReturnRequestServiceTest`, `BackendLogicFixesTest` |
| **4.9. Thông báo Trong Ứng dụng** | **M5** | 2 | **2 / 2 PASS** | *(Chờ M5 ký)* | `InAppNotificationTest`, `StorefrontAndOperationsPolishTest`, `BackendLogicFixesTest` |
| **4.10. Giám sát Admin, Đối soát CSV & Audit** | **M6** | 5 | **5 / 5 PASS** | *(Chờ M6 ký)* | `AdminMonitoringAndSettlementTest`, `SettlementServiceTest`, `FinancialReconciliationTest`, `VendorDashboardStatsTest`, `OperationsEnhancementTest` |
| **4.11. Yêu thích, Đánh giá & SEO** | **M5** | 3 | **3 / 3 PASS** | *(Chờ M5 ký)* | `WishlistAndStoreTest`, `ReviewTest`, `OperationsEnhancementTest`, `EndToEndPurchaseFlowTest` |
| **4.12. Giao diện, Responsive & Bảo mật** | **M5** *(+ M1–M6)* | 3 | **2 / 3 PASS** *(1 Visual)* | *(Chờ M1–M6 ký)* | `StorefrontAndOperationsPolishTest`, `IngredientSearchTest`, `AuthorizationTest` *(riêng `UAT-UX-01` thực hiện qua 6 gói FE)* |
| **Tổng cộng** | **M1–M6** | **58** | **56 Auto-PASS · 1 CLI Load · 1 Visual Manual** | *(Cập nhật sau phiên test nhóm)* | **33 file test · 343 test cases · 2.812 assertions** |

### 3.3. Ma trận ánh xạ chi tiết 58 mã kịch bản UAT

| Mã TC | Phụ trách | Trạng thái Auto-Verify | Bằng chứng kiểm chứng tự động | Kết quả Thủ công |
| :--- | :---: | :---: | :--- | :---: |
| `UAT-AUTH-01` | M2 | PASS | `AuthenticationTest` (registration hash, ignore role/status, duplicate email) | [ ] |
| `UAT-AUTH-02` | M2 | PASS | `AuthenticationTest` (demo login/logout, session regenerate) | [ ] |
| `UAT-AUTH-03` | M2 | PASS | `AuthenticationTest` + `BackendLogicFixesTest` (5 fails lockout, countdown, IP spray) | [ ] |
| `UAT-AUTH-04` | M2 | PASS | `AuthenticationTest` (locked user denied + active session logged out immediately) | [ ] |
| `UAT-AUTH-05` | M2 | PASS | `AuthorizationTest` (guest redirect, role isolation 403 matrix) | [ ] |
| `UAT-AUTH-06` | M2 | PASS | `PasswordResetAndVoucherCheckoutTest` + `StorefrontAndOperationsPolishTest` (password reset, profile & password update) | [ ] |
| `UAT-VND-01` | M3 | PASS | `VendorRegistrationTest` (PDF/JPG/PNG ≤ 5MB, private disk, reject invalid file) | [ ] |
| `UAT-VND-02` | M3 | PASS | `VendorRegistrationTest` + `AuthorizationTest` (pending vendor blocked to `/vendor/pending`) | [ ] |
| `UAT-VND-03` | M3 | PASS | `VendorRegistrationTest` (admin download 200, non-admin 403, not public URL) | [ ] |
| `UAT-VND-04` | M3 | PASS | `VendorStatusTest` + `BackendLogicFixesTest` (reject reason required, resubmit, true `old_values`) | [ ] |
| `UAT-VND-05` | M3 | PASS | `VendorStatusTest` + `Uc04ProductSearchTest` + `WishlistAndStoreTest` (approve/suspend, catalog & store 404, audit) | [ ] |
| `UAT-CAT-01` | M4 | PASS | `Admin\IngredientManagementTest` (CRUD, duplicate guard, used-ingredient delete guard) | [ ] |
| `UAT-CAT-02` | M4 | PASS | `CatalogAndBatchTest` + `IngredientSearchTest` (lookup alias, create SKU, submit) | [ ] |
| `UAT-CAT-03` | M4 | PASS | `CatalogAndBatchTest` (used SKU/product delete blocked, cross-vendor 403) | [ ] |
| `UAT-CAT-04` | M4 | PASS | `InAppNotificationTest` + `BackendLogicFixesTest` (approve/reject/hide/restore + notify) | [ ] |
| `UAT-CAT-05` | M4 | PASS | `Uc04ProductSearchTest` + `StorefrontAndOperationsPolishTest` (`/products`, `/products/{slug}`, API 422) | [ ] |
| `UAT-CAT-06` | M4 | PASS | `SearchSuggestAndAjaxCartTest` + `P0PriorityImprovementsTest` + `WishlistAndStoreTest` (suggest, INCI/alias search, filter chips, `/stores/{id}`) | [ ] |
| `UAT-CAT-07` | M4 | PASS | `SearchSuggestAndAjaxCartTest` + `P0PriorityImprovementsTest` (unified 2-button cards, `#bp-quick-buy-modal`, PDP Buy-Now) | [ ] |
| `UAT-INV-01` | M4 | PASS | `VendorOperationsTest` + `OperationsEnhancementTest` (FEFO ordering, available stock & ≤ 30-day expiring batch alert) | [ ] |
| `UAT-INV-02` | M4 | PASS | `VendorOperationsTest` + `CatalogAndBatchTest` (signed adjust, reason required, reserved guard) | [ ] |
| `UAT-INV-03` | M4 | PASS | `VendorOperationsTest` + `CatalogAndBatchTest` (cross-vendor batch 403) | [ ] |
| `UAT-INV-04` | M4 | PASS | `VendorOperationsTest` + `SprintFourSellabilityTest` (`batches:expire` VN timezone & idempotent) | [ ] |
| `UAT-INV-05` | M4 | PASS | `StorefrontAndOperationsPolishTest` (`/vendor/inventory/create`, duplicate/expiry/ownership guards) | [ ] |
| `UAT-ORD-01` | M1 | PASS | `CartServiceTest` + `CheckoutAndFefoTest` + `SearchSuggestAndAjaxCartTest` (multi-vendor cart, AJAX count & badge) | [ ] |
| `UAT-ORD-01B` | M1 | PASS | `StorefrontAndOperationsPolishTest` (post-merger address nullable `district`, `pre_merger_address`, single default CRUD, 403) | [ ] |
| `UAT-ORD-02` | M1 | PASS | `CheckoutAndFefoTest` + `StorefrontAndOperationsPolishTest` (split orders, commission snapshot, idempotency) | [ ] |
| `UAT-ORD-03` | M1 | PASS | `S3InventoryFefoTest` + `CheckoutAndFefoTest` (FEFO nearest expiry first, multi-batch split) | [ ] |
| `UAT-ORD-04` | M1 | PASS | `OrderStatusServiceTest` + `CheckoutAndFefoTest` + `BackendLogicFixesTest` (release stock, block paid online cancel) | [ ] |
| `UAT-ORD-05` | M1 | CLI Evidence | `tests/Load/S5CheckoutConcurrency.php` & [SPRINT_5_M3_CONCURRENCY_REPORT.md](SPRINT_5_M3_CONCURRENCY_REPORT.md) | [ ] |
| `UAT-ORD-06` | M1 | PASS | `P0PriorityImprovementsTest` (`buy_now=1` & `selected_sku_ids` isolate order, preserve remaining cart items) | [ ] |
| `UAT-ORD-07` | M1 | PASS | `PasswordResetAndVoucherCheckoutTest` + `P0PriorityImprovementsTest` (voucher preview/redemption, cancel & full-reject restore) | [ ] |
| `UAT-PAY-01` | M1 | PASS | `PaymentServiceTest` (tampered/missing/expired HMAC signature → 403) | [ ] |
| `UAT-PAY-02` | M1 | PASS | `PaymentServiceTest` (FAILED callback & retry with new `txn_ref`) | [ ] |
| `UAT-PAY-03` | M1 | PASS | `PaymentServiceTest` (PAID callback updates order + strict `txn_ref` idempotency) | [ ] |
| `UAT-PAY-04` | M1 | PASS | `PasswordResetAndVoucherCheckoutTest` (direct checkout with `mock_gateway`/`vnpay`/`momo` → redirect to gateway) | [ ] |
| `UAT-FUL-01` | M3 | PASS | `VendorOperationsTest` (scoped list, filter preserved on pagination, foreign order 403) | [ ] |
| `UAT-FUL-02` | M3 | PASS | `OrderStatusServiceTest` + `VendorOperationsTest` + `OperationsEnhancementTest` (lifecycle, commit once on `shipped`, queued email) | [ ] |
| `UAT-FUL-03` | M3 | PASS | `VendorOperationsTest` + `OrderStatusServiceTest` + `P0PriorityImprovementsTest` (reject reason, release stock & voucher) | [ ] |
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
| `UAT-ADM-04` | M6 | PASS | `SettlementServiceTest` + `FinancialReconciliationTest` + `OperationsEnhancementTest` (0 ₫ diff, idempotent, refund deduction, UTF-8 CSV export) | [ ] |
| `UAT-ADM-05` | M6 | PASS | `AdminMonitoringAndSettlementTest` (audit filter by actor/action/entity/date, non-admin 403) | [ ] |
| `UAT-ENG-01` | M5 | PASS | `WishlistAndStoreTest` (AJAX wishlist toggle, badge count, `/customer/wishlist`) | [ ] |
| `UAT-ENG-02` | M5 | PASS | `ReviewTest` + `EndToEndPurchaseFlowTest` (completed-only review, 1 per item, rating summary, admin toggle visible/hidden) | [ ] |
| `UAT-ENG-03` | M5 | PASS | `OperationsEnhancementTest` + `EndToEndPurchaseFlowTest` (4-step order tracker, `/sitemap.xml`, SEO meta/OG, local fonts) | [ ] |
| `UAT-UX-01` | M1–M6 | Manual Visual | Kiểm tra trực quan qua **6 gói FE song song (`FE-1` → `FE-6`)** tại `375px / 768px / 1280px` | [ ] |
| `UAT-UX-02` | M5 | PASS | Quét tĩnh Blade + `IngredientSearchTest` (escaped HTML chống XSS) | [ ] |
| `UAT-UX-03` | M5 | PASS | `AuthorizationTest` (403) + `StorefrontAndOperationsPolishTest` (404) + standalone `500.blade.php` + `APP_DEBUG=false` | [ ] |

---

## 4. Nhật Ký Lỗi Phát Hiện & Khắc Phục Trong Các Đợt Kiểm Tra (Defect Log)

Toàn bộ **19 lỗi / điểm tồn đọng** phát hiện qua 2 đợt rà soát (06/12/2026 & 07/12/2026) đã được sửa triệt để, gắn test hồi quy và kiểm chứng **PASS**:

| Mã lỗi | Phân loại | Mức độ | Mô tả lỗi phát hiện | Giải pháp khắc phục | Đợt sửa | Trạng thái |
| :--- | :--- | :---: | :--- | :--- | :---: | :---: |
| **DEF-01** | Luồng Web UI | High | Khách hàng chưa có trang Catalog HTML (`/products`, `/products/{slug}`) và nút *Thêm vào giỏ* trực tiếp trên web. | Xây dựng `CatalogController` + views `catalog/index` & `catalog/show` dùng `ProductSearchService`, nối form `POST /customer/cart/items`. | `ab5d930` | **Fixed & Verified** |
| **DEF-02** | Luồng Checkout | High | Khách tự đăng ký mới không thể đặt hàng vì thiếu chức năng quản lý & thêm Địa chỉ giao hàng. | Xây dựng `AddressController` (CRUD + đổi mặc định atomic theo `AddressPolicy`) và form thêm địa chỉ ngay trên Checkout. | `ab5d930` | **Fixed & Verified** |
| **DEF-03** | Nghiệp vụ Kho | Medium | Vendor chưa có giao diện nhập lô hàng mới (Inbound Batch) trực tiếp trên `/vendor/inventory`. | Bổ sung `BatchService::createInbound()`, `InventoryController@create/store` và form `/vendor/inventory/create`. | `ab5d930` | **Fixed & Verified** |
| **DEF-04** | Trả hàng ↔ Đối soát | High | `orders:complete` chưa chặn tự hoàn tất đơn có yêu cầu trả hàng mở; `SettlementService` chưa khấu trừ khoản đã hoàn (`refunded`). | Chặn `orders:complete` & `SettlementService` với đơn còn trả hàng mở; tự động khấu trừ `refund_amount` vào `refund`/`net_payout`. | `ab5d930` | **Fixed & Verified** |
| **DEF-05** | Trang lỗi & Nhãn UI | Medium | Thiếu trang lỗi `404.blade.php` & `500.blade.php`; UI còn mã sprint nội bộ `(S3-xx)` và lịch `orders:complete` thiếu timezone VN. | Tạo trang `404`/`500` (standalone an toàn), gỡ mã sprint khỏi UI, đồng bộ `Asia/Ho_Chi_Minh` cho `orders:complete`. | `ab5d930` | **Fixed & Verified** |
| **DEF-06** | Code Style (CI) | Medium | 18 file PHP toàn repo lệch chuẩn Laravel Pint (gây rủi ro fail bước Pint trên CI). | Chạy chuẩn hóa `./vendor/bin/pint` đạt PASS toàn repo. | `c7dbeee` | **Fixed & Verified** |
| **DEF-07** | SQL DDL | High | `database/schema.sql` thiếu các migration mới và lỗi cú pháp khi chạy trực tiếp trên MySQL 8.0. | Đồng bộ đầy đủ bảng, sửa cú pháp & cập nhật `CHECK` của `stock_movements`; kiểm chứng import sạch trên MySQL 8.0. | `c7dbeee`, `a1ae4d1` | **Fixed & Verified** |
| **DEF-08** | UI/UX | High | Footer dùng class Tailwind không được nạp (mất style) và bị lặp 2 footer trên trang chủ. | Chuyển `partials/footer.blade.php` sang CSS `.app-footer` đồng bộ và gỡ footer lặp ở `home.blade.php`. | `95c1c6a` | **Fixed & Verified** |
| **DEF-09** | UI/UX | High | Phân trang `->links()` ở Trả hàng & Thông báo dùng template Tailwind khiến mũi tên SVG phóng to vỡ layout. | Chuyển sang partial `vendor.partials.pagination` kèm CSS dùng chung `.operations-pagination`. | `95c1c6a` | **Fixed & Verified** |
| **DEF-10** | UI/UX | Medium | Không có đường dẫn tới `/vendor/register` trên giao diện; lỗi validation hiển thị lặp 2 lần ở `/login` và trả hàng. | Bổ sung link *Mở gian hàng* và cơ chế `suppress_global_errors` loại bỏ khung lỗi lặp. | `95c1c6a` | **Fixed & Verified** |
| **DEF-11** | UI/UX | Medium | Trang Trả hàng & Thông báo hiển thị dạng list thô, trang Thanh toán bó hẹp, Header thiếu badge số chưa đọc & giỏ hàng. | Thiết kế lại bảng/thẻ trạng thái, mở rộng bố cục wide và thêm View Composer badge Header. | `95c1c6a` | **Fixed & Verified** |
| **DEF-12** | Logic Backend | High | `VendorStatusService` ghi nhầm giá trị mới vào `audit_logs.old_values` và thiếu `lockForUpdate()`. | Khóa dòng `lockForUpdate()` trong transaction và chụp `old_values` trước khi gọi `$locked->update()`. | `a1ae4d1` | **Fixed & Verified** |
| **DEF-13** | Logic Backend | High | `ReturnRequestService` & `CommissionService` dùng ngày UTC thay vì `Asia/Ho_Chi_Minh`. | Đổi sang `InventoryDate::today()`, `Carbon::today('Asia/Ho_Chi_Minh')` và `whereDate('effective_from', '<=', ...)`. | `a1ae4d1` | **Fixed & Verified** |
| **DEF-14** | Logic Backend | High | Vendor chuyển `delivered → completed` khi còn trả hàng mở; COD hoàn tất chưa tự đồng bộ `paid`; khách hủy được đơn online đã `paid`. | Chặn chuyển `completed` khi còn trả hàng mở, tự đồng bộ `paid` cho COD, chặn hủy đơn online đã `paid`. | `a1ae4d1` | **Fixed & Verified** |
| **DEF-15** | Hạ tầng & Setup | Medium | `setup.bat`/`setup.sh` ghi đè `APP_KEY`, thiếu `db:seed` & `storage:link`; Nginx thiếu security headers. | Sửa script setup an toàn và bổ sung security headers + chặn dotfile trong Nginx. | `0167166` | **Fixed & Verified** |
| **DEF-16** | Tìm kiếm INCI (P0) | High | Thanh tìm kiếm gợi ý hoạt chất INCI (`/search/suggest`) nhưng `ProductSearchService` chưa truy vấn `product_ingredients` / `ingredients` / `ingredient_aliases`. | Bổ sung `EXISTS` tìm khớp `display_name`, `inci_name`, `alias` trong `ProductSearchService` và mở rộng alias trong `SearchSuggestController`. | 07/12/2026 | **Fixed & Verified** |
| **DEF-17** | Mua ngay & Giỏ hàng (P0) | High | Luồng `Mua ngay` (`buy_now=1`) gộp luôn sản phẩm cũ trong giỏ vào đơn mới; giỏ hàng chưa có checkbox chọn món thanh toán một phần. | Thêm `onlySkuIds`/`selected_sku_ids` trong `CartService`, `CheckoutService`, `CheckoutController`, `AddressController` và checkbox chọn món + tính tổng động trong `cart/index.blade.php`. | 07/12/2026 | **Fixed & Verified** |
| **DEF-18** | Voucher ↔ Từ chối đơn (P0) | High | Khi Vendor từ chối tất cả đơn con (đơn cha chuyển `cancelled`), lượt Voucher không được hoàn lại như khi khách hủy. | Gọi idempotent `VoucherService::releaseForOrder()` trong `OrderStatusService::deriveParentStatus()` khi đơn cha chuyển `cancelled` (giữ nguyên khi chỉ từ chối 1 phần đơn đa shop). | 07/12/2026 | **Fixed & Verified** |
| **DEF-19** | Đồng nhất UI Mua hàng (P0) | Medium | Thẻ sản phẩm trên `/products` và `/stores/{id}` dùng mẫu cũ khác trang chủ, thiếu 2 nút + pop-up phân loại; PDP thiếu nút `Mua ngay` và `.bp-qb-backdrop[hidden]` cần quy tắc ẩn tường minh. | Tạo `ProductCardEnricher`, chuyển CSS `.bp-pcard*` dùng chung sang `sellzy-theme.css`, đồng nhất thẻ 2 nút + pop-up trên cả 3 trang và bổ sung nút `Mua ngay` trên PDP. | 07/12/2026 | **Fixed & Verified** |

---

## 5. Kết Luận & Đề Xuất Trước Khi Bảo Vệ

1. **Kết luận kỹ thuật:** Hệ thống BeautyPals (cập nhật 12/12/2026) đã hoàn thiện cả các phân hệ cốt lõi lẫn các tính năng mở rộng (`Voucher`, `Đánh giá`, `Wishlist`, `Public Storefront`, `Quên mật khẩu`, `Địa chỉ hậu sáp nhập`, `Pop-up chọn phân loại & Mua ngay tách giỏ`, `Tìm kiếm INCI/Alias`, `Xuất CSV đối soát`, `Cảnh báo lô cận hạn FEFO`) với **343/343 test PHPUnit PASS (2.812 assertions)**, **0 lỗi Pint**, **dung sai tài chính 0 ₫**.
2. **Hạng mục nhóm cần hoàn tất song song trước khi ký biên bản cuối:**
   - **Bước 1 (Chạy đồng thời 6 người — không chờ nhau):** Cả 6 thành viên **M1–M6** chạy gói Review Frontend độc lập `FE-1` → `FE-6` theo Bảng 2.1 trong [UAT_CHECKLIST.md](UAT_CHECKLIST.md) trên `http://localhost:8081` ở 3 kích thước `375px / 768px / 1280px` và điền kết quả vào Bảng 3.1 phía trên.
   - **Bước 2:** Hoàn thành các kịch bản UAT nghiệp vụ theo phân công chéo, chụp ảnh màn hình bằng chứng và điền chữ ký xác nhận ở Mục 6 bên dưới.

---

## 6. Xác Nhận Ký Duyệt Báo Cáo UAT (Sign-off)

| Mã TV | Họ và tên | MSSV | Vai trò | Gói FE | Kết luận UAT | Ngày ký | Chữ ký |
| :---: | :--- | :---: | :--- | :---: | :---: | :---: | :---: |
| **M1** | Nguyễn Nữ Trà Giang | `24520418` | Trưởng nhóm · Điều phối UAT | FE-1 | ☐ Chấp nhận / ☐ Từ chối | | |
| **M2** | Trần Nhụy Tam Tử Phục | `24521400` | Thành viên kiểm thử | FE-2 | ☐ Chấp nhận / ☐ Từ chối | | |
| **M3** | Nguyễn Tiến Đạt | `24520285` | Thành viên kiểm thử | FE-3 | ☐ Chấp nhận / ☐ Từ chối | | |
| **M4** | Nguyễn Vũ Duy | `24520394` | Thành viên kiểm thử | FE-4 | ☐ Chấp nhận / ☐ Từ chối | | |
| **M5** | Nguyễn Hoàng Thanh Ngân | `24521129` | Thành viên kiểm thử (UI/UX) | FE-5 | ☐ Chấp nhận / ☐ Từ chối | | |
| **M6** | Nguyễn Thụy Vân Trang | `24521818` | Phụ trách QA / Test · Lập báo cáo | FE-6 | ☐ Chấp nhận / ☐ Từ chối | | |
| **GVHD** | ThS. Tạ Việt Phương | — | Giảng viên hướng dẫn | — | ☐ Đạt / ☐ Cần bổ sung | | |
