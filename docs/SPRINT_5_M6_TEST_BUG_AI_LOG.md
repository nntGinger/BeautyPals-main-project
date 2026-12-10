# S5-17 · Tổng hợp Bằng chứng Kiểm thử, Bug Log & AI Development Log

> **Phụ trách:** Nguyễn Thụy Vân Trang (M6 · MSSV: `24521818`)  
> **Dự án:** Sàn Thương mại Điện tử Mỹ phẩm Đa nhà bán BeautyPals (IS207 / IS217.R11 — Nhóm 8)  
> **Nền kiểm chứng:** Nhánh `main` · Commit nền `8cb85e1` (Docker Compose PHP 8.4-FPM + Nginx Alpine + MySQL 8.0)  
> **Ngày tổng hợp:** 09/12/2026

---

## 1. Tổng hợp Bằng chứng Kiểm thử (Test Evidence)

### 1.1. Kết quả kiểm chứng tự động mới nhất trên nền `main` (`8cb85e1`)

So với mốc **92 tests** trong tài liệu hướng dẫn Sprint 5 ban đầu, bộ kiểm thử tự động của toàn nhóm đến giai đoạn hoàn thiện trên `main` đã mở rộng lên **31 bộ PHPUnit (309 ca kiểm thử, 2.152 assertions)** cùng **2 kịch bản kiểm thử chịu tải đồng thời trên MySQL 8.0** và **49 kịch bản UAT**.

| Hạng mục kiểm chứng | Lệnh / Công cụ | Môi trường | Kết quả đo được | Tài liệu gốc đối chiếu |
| --- | --- | --- | --- | --- |
| **Toàn bộ PHPUnit Suite (chạy lại S5-17)** | `docker compose exec -T app php artisan test --no-ansi` | Docker PHP 8.4 · SQLite `:memory:` | **309 passed (2.152 assertions), 0 failed** (`43.55s`) | Kết quả chạy trực tiếp 09/12/2026 |
| **PHPUnit trên MySQL 8.0 (tiền-UAT)** | `php artisan test` (7 bộ lõi & full suite trước `BackendLogicFixesTest`) | Docker PHP 8.4 · MySQL 8.0 | **108/108 ca lõi PASS (577 assertions)**; **302/302 full suite PASS (2.095 assertions)** | [UAT_REPORT.md](UAT_REPORT.md#L27-L32) |
| **Chuẩn hóa Code Style (Laravel Pint)** | `docker compose exec -T app ./vendor/bin/pint --test` | Docker PHP 8.4 | **217 / 217 file PHP PASS** | Kết quả chạy trực tiếp 09/12/2026 |
| **Kiểm chứng DDL `database/schema.sql`** | Import trực tiếp vào DB tạm `schema_verify_s518` | Docker MySQL 8.0 | Tạo sạch đủ **35 bảng**, `0` lỗi cú pháp/ràng buộc | Kiểm chứng S5-18 (09/12/2026) |
| **Kiểm thử đồng thời Checkout & FEFO (S5-07)** | `tests/Load/S5CheckoutConcurrency.php` & `S5SameKeyConcurrency.php` | Docker MySQL 8.0.46 (20 & 10 PHP CLI workers) | **20/20** (5 thành công, 15 hết hàng, 0 oversell, 0 lỗi DB); **10/10** same-key trả 1 Order ID duy nhất | [SPRINT_5_M3_CONCURRENCY_REPORT.md](SPRINT_5_M3_CONCURRENCY_REPORT.md) |
| **Đối soát Hoa hồng & Settlement (S5-11)** | `tests/Feature/FinancialReconciliationTest.php` & Excel tính tay | Docker PHP 8.4 · SQLite `:memory:` | Toàn bộ ca CC01–CC09 & ST01–ST06 khớp bảng tính tay, **sai số 0 ₫** | [S5-11_bien_ban_nghiem_thu.md](reconciliation/S5-11_bien_ban_nghiem_thu.md) |
| **UAT 49 kịch bản (4 vai trò)** | 49 kịch bản trong `UAT_CHECKLIST.md` | HTTP/Service PHPUnit + CLI + Visual | **47/49 Auto-Verified PASS**, **1 CLI Load** (`UAT-ORD-05`), **1 Visual Manual** (`UAT-UX-01`) | [UAT_CHECKLIST.md](UAT_CHECKLIST.md), [UAT_REPORT.md](UAT_REPORT.md) |

### 1.2. Chi tiết 31 bộ kiểm thử PHPUnit đạt chuẩn (309 ca)

| STT | Bộ kiểm thử (`tests/...`) | Số ca PASS | Phân hệ bao phủ chính |
| :---: | --- | :---: | --- |
| 1 | `Unit\CommissionServiceTest` | 20 | Quy tắc hoa hồng theo danh mục/cha/default, làm tròn half-up, biên 0%–100% |
| 2 | `Unit\ExampleTest` | 1 | Kiểm tra unit cơ bản |
| 3 | `Unit\OrderStateMachineTest` | 11 | Chuyển trạng thái hợp lệ/không hợp lệ và trạng thái kết thúc của `VendorOrder` |
| 4 | `Feature\Admin\IngredientManagementTest` | 4 | Admin CRUD thành phần INCI & alias, chặn xóa khi đang gắn sản phẩm |
| 5 | `Feature\AdminMonitoringAndSettlementTest` | 5 | Dashboard GMV/doanh thu, giám sát đơn, khóa/mở user, đối soát & Audit Log |
| 6 | `Feature\AdminRefundTest` | 9 | Admin xác nhận hoàn tiền trả hàng, mã tham chiếu duy nhất, rollback khi audit lỗi |
| 7 | `Feature\AuthenticationTest` | 11 | Đăng ký Customer, đăng nhập demo, khóa tài khoản, throttle 5 lần sai/15 phút |
| 8 | `Feature\AuthorizationTest` | 6 | Ma trận RBAC 4 vai trò (Guest/Customer/Vendor/Admin) và trang 403 |
| 9 | `Feature\BackendLogicFixesTest` | 6 | Khóa chuyển trạng thái Vendor, timezone VN, chặn hoàn tất khi còn trả hàng mở, đồng bộ COD `paid` |
| 10 | `Feature\CartServiceTest` | 19 | Thêm/cập nhật/xóa giỏ hàng đa nhà bán, validate tồn & biến thể |
| 11 | `Feature\CatalogAndBatchTest` | 10 | Tạo/sửa sản phẩm A-06, chuẩn hóa SKU, bảo vệ xóa, xuất lô kiểm tra lại HSD |
| 12 | `Feature\CheckoutAndFefoTest` | 6 | Đặt COD đa Vendor, `idempotency_key`, FEFO nhiều lô, chống oversell, hủy & hoàn tất đơn |
| 13 | `Feature\CustomerReturnRequestTest` | 9 | Customer tạo yêu cầu trả hàng trong cửa sổ 7 ngày `delivered`, chặn khi đã `completed` |
| 14 | `Feature\ExampleTest` | 1 | Smoke test trang chủ `/` |
| 15 | `Feature\FinancialReconciliationTest` | 10 | Đối chiếu chéo 100% với bảng tính tay `S5-11_bang_tinh_tay.xlsx` |
| 16 | `Feature\InAppNotificationTest` | 5 | Tạo thông báo khi đặt đơn/đổi trạng thái/duyệt SP/đối soát và đánh dấu đã đọc |
| 17 | `Feature\IngredientSearchTest` | 4 | Tìm kiếm INCI/display name/alias (VD: `Vitamin B3` → `Niacinamide`), escape wildcard |
| 18 | `Feature\OrderStateMachinePersistenceTest` | 5 | Lưu vết chuyển trạng thái và `order_status_history` |
| 19 | `Feature\OrderStatusServiceTest` | 41 | Toàn bộ vòng đời đơn hàng, nhả giữ tồn khi hủy/từ chối, trừ tồn khi `shipped`, `orders:complete` |
| 20 | `Feature\PaymentServiceTest` | 10 | Mô phỏng thanh toán & callback ký HMAC-SHA256, chống chữ ký giả/hết hạn, idempotent `txn_ref` |
| 21 | `Feature\ReturnRequestServiceTest` | 25 | Nghiệp vụ duyệt/nhận/kiểm tra hàng trả, hoàn kho về đúng batch gốc, hoàn tiền |
| 22 | `Feature\S3InventoryFefoTest` | 11 | Thuật toán giữ chỗ FEFO ưu tiên lô gần hạn, bỏ qua lô hết hạn/cách ly |
| 23 | `Feature\SettlementServiceTest` | 5 | Tạo kỳ đối soát, khấu trừ khoản hoàn trả, chống trùng kỳ, đánh dấu `paid` |
| 24 | `Feature\SprintFourSellabilityTest` | 5 | Điều kiện bán được theo lô, múi giờ `Asia/Ho_Chi_Minh`, `batches:expire` |
| 25 | `Feature\StorefrontAndOperationsPolishTest` | 6 | Trang `/products`, `/products/{slug}`, sổ địa chỉ `/customer/addresses`, `/vendor/inventory/create`, 404 |
| 26 | `Feature\Uc04ProductSearchTest` | 13 | API `/api/catalog/products` lọc danh mục cha-con, thương hiệu, khoảng giá, thành phần |
| 27 | `Feature\VendorDashboardStatsTest` | 2 | Doanh thu 7 ngày và Top SKU bán chạy của Vendor |
| 28 | `Feature\VendorOperationsTest` | 13 | Danh sách đơn Vendor phân trang giữ filter, điều chỉnh tồn kho có lý do & audit |
| 29 | `Feature\VendorRegistrationTest` | 12 | Đăng ký gian hàng kèm giấy phép PDF/JPG/PNG trên private disk, tải file bảo vệ cho Admin |
| 30 | `Feature\VendorReturnRequestTest` | 9 | Vendor duyệt/nhận/kiểm tra hàng trả và hoàn kho đúng batch gốc |
| 31 | `Feature\VendorStatusTest` | 15 | Admin duyệt/từ chối/tạm ngưng/mở lại Vendor, resubmit, ghi Audit Log |
| **Tổng** | **31 test suites** | **309** | **2.152 assertions · 0 failed** |

---

## 2. Bug Log Tổng hợp (Sprint 3 → Sprint 5 / Tiền-UAT)

> Tổng hợp các lỗi thực tế đã phát hiện, tái hiện/phân tích nguyên nhân, khắc phục và kiểm chứng hồi quy trên mã nguồn nhóm. Chi tiết từng đợt xem thêm tại [SPRINT_3_M6_BUG_LOG.md](SPRINT_3_M6_BUG_LOG.md), [SPRINT_5_M3_BUG_LOG.md](SPRINT_5_M3_BUG_LOG.md), [SPRINT_5_M2_CATALOG_INVENTORY.md](SPRINT_5_M2_CATALOG_INVENTORY.md) và [UAT_REPORT.md](UAT_REPORT.md#L120-L141).

| Mã lỗi | Giai đoạn | Mức độ | Luồng / Route ảnh hưởng | Nguyên nhân gốc | Cách khắc phục & Commit | Trạng thái kiểm chứng |
| --- | --- | :---: | --- | --- | --- | --- |
| **S3-16-BUG-01** | Sprint 3 (M6) | High | `GET /customer/orders/{order}` (`Customer\OrderController::show`) | Closure eager loading `vendorOrders.statusHistories` khai báo type hint `Builder` trong khi Laravel truyền `HasMany`, gây `TypeError` (HTTP 500). | Đổi type hint sang `Illuminate\Database\Eloquent\Relations\HasMany` (`006a8e9`). | **Fixed & Verified** (`CheckoutAndFefoTest`, 6 ca PASS) |
| **S5-06-BUG-01** | Sprint 5 (M2) | High | `VendorOrder` chuyển `packed → shipped` (`InventoryService`) | Sau khi reserve FEFO, nếu lô bị chuyển sang `expired`/`quarantined` hoặc đến HSD hôm nay, hệ thống vẫn trừ tồn vật lý khi xuất kho. | Kiểm tra lại `status = active` và `exp_date` theo ngày VN dưới khóa Batch trước khi xuất kho; rollback toàn bộ nếu không hợp lệ (`feat/s5-06-04-catalog-inventory`). | **Fixed & Verified** (`CatalogAndBatchTest`, 10 ca PASS) |
| **S5-09-01** | Sprint 5 (M3) | High | `POST /customer/checkout` đồng thời 20 user khác `idempotency_key` (`CheckoutService::place`) | Truy vấn `SELECT ... FOR UPDATE` trên `orders.idempotency_key` chưa tồn tại có thể tạo gap lock gây deadlock MySQL 1213 (`SQLSTATE 40001`) khi nhiều worker `INSERT INTO orders` đồng thời. | Bỏ `->lockForUpdate()` ở `existingInTx`, giữ khóa Cart/CartItem/Batch và unique constraint `uq_orders_idempotency` (`7d1599d`). | **Fixed & Verified** (`S5CheckoutConcurrency.php`: 5 OK, 15 hết hàng, 0 lỗi) |
| **S5-09-02** | Sprint 5 (M3) | High | 10 request đồng thời cùng Customer & cùng `idempotency_key` (`CheckoutService::place`) | Kiểm tra Order tồn tại trước khi giành khóa Cart khiến 9 worker sau đọc dữ liệu cũ rồi vấp `ValidationException: Giỏ hàng của bạn đang trống.` sau khi worker 1 xóa giỏ. | Khóa `Cart` bằng `lockForUpdate()` trước khi kiểm tra lại Order theo `idempotency_key` trong transaction (`7d1599d`). | **Fixed & Verified** (`S5SameKeyConcurrency.php`: 10/10 cùng 1 Order ID) |
| **DEF-01** | Tiền-UAT | High | `/products`, `/products/{slug}` (`CatalogController`) | Thiếu trang HTML storefront và nút *Thêm vào giỏ* nối trực tiếp sang `POST /customer/cart/items`. | Bổ sung `CatalogController` + views `catalog/index` & `catalog/show` dùng `ProductSearchService` (`ab5d930`). | **Fixed & Verified** (`StorefrontAndOperationsPolishTest`) |
| **DEF-02** | Tiền-UAT | High | `/customer/addresses`, `/customer/checkout` (`AddressController`) | Khách tự đăng ký chưa có giao diện quản lý/thêm địa chỉ giao hàng để checkout. | Thêm `AddressController` CRUD + `AddressPolicy` + form thêm địa chỉ ngay trên checkout (`ab5d930`). | **Fixed & Verified** (`StorefrontAndOperationsPolishTest`) |
| **DEF-03** | Tiền-UAT | Medium | `/vendor/inventory/create` (`InventoryController`) | Vendor thiếu form nhập lô mới (Inbound Batch) trên giao diện web. | Thêm `BatchService::createInbound()`, `InventoryController@create/store` (`ab5d930`). | **Fixed & Verified** (`StorefrontAndOperationsPolishTest`) |
| **DEF-04** | Tiền-UAT | High | `orders:complete`, `SettlementService` | `orders:complete` chưa chặn đơn đang có yêu cầu trả hàng mở; `SettlementService` chưa khấu trừ khoản đã hoàn (`refunded`). | Chặn hoàn tất khi còn trả hàng mở; khấu trừ `refund_amount` vào đối soát (`ab5d930`). | **Fixed & Verified** (`BackendLogicFixesTest`, `SettlementServiceTest`) |
| **DEF-05** | Tiền-UAT | Medium | Trang lỗi `404`/`500`, UI labels, scheduler `orders:complete` | Thiếu view `404.blade.php` & `500.blade.php`, còn nhãn nội bộ `(S3-xx)` trên UI và thiếu timezone `Asia/Ho_Chi_Minh`. | Bổ sung trang `404`/`500` standalone an toàn, gỡ mã sprint UI, đồng bộ timezone VN (`ab5d930`). | **Fixed & Verified** (`StorefrontAndOperationsPolishTest`, `schedule:list`) |
| **DEF-06** | Tiền-UAT | Medium | 18 file PHP toàn repo | Lệch chuẩn code style Laravel Pint. | Chuẩn hóa `./vendor/bin/pint` (`c7dbeee`). | **Fixed & Verified** (217/217 PASS) |
| **DEF-07** | Tiền-UAT | High | `database/schema.sql` | Thiếu các migration mới và lỗi cú pháp MySQL 8.0 (`default_user_id` generated + `ON DELETE CASCADE`, từ khóa `function`). | Đồng bộ đủ 35 bảng và sửa cú pháp MySQL 8.0 (`c7dbeee`, `a1ae4d1`). | **Fixed & Verified** (Import sạch MySQL 8.0) |
| **DEF-08 → DEF-11** | Tiền-UAT | Medium–High | Giao diện Footer, Phân trang, Link `/vendor/register`, Bảng trả hàng & Thông báo | CSS Tailwind không nạp ở footer/pagination làm vỡ layout; thiếu link đăng ký Vendor; lỗi validation lặp 2 lần; badge thông báo/giỏ chưa hiển thị. | Chuẩn hóa CSS `.app-footer`, `.operations-pagination`, `.card--wide`, bổ sung link & View Composer badge, cờ `suppress_global_errors` (`95c1c6a`). | **Fixed & Verified** (`StorefrontAndOperationsPolishTest`) |
| **DEF-12** | Tiền-UAT | High | `VendorStatusService` → `audit_logs` | Ghi nhầm giá trị mới vào `audit_logs.old_values` (do `syncOriginal()` sau `update()`) và thiếu `lockForUpdate()`. | Khóa dòng `lockForUpdate()` và chụp `old_values` trước `$locked->update()` (`a1ae4d1`). | **Fixed & Verified** (`BackendLogicFixesTest`, `VendorStatusTest`) |
| **DEF-13** | Tiền-UAT | High | `ReturnRequestService`, `CommissionService` | Dùng ngày UTC thay vì `Asia/Ho_Chi_Minh` và `where()` lệch kiểu ngày trên SQLite. | Đổi sang `InventoryDate::today()`, `Carbon::today('Asia/Ho_Chi_Minh')` và `whereDate()` (`a1ae4d1`). | **Fixed & Verified** (`ReturnRequestServiceTest`, `CommissionServiceTest`) |
| **DEF-14** | Tiền-UAT | High | Vòng đời đơn Vendor, Hủy đơn online đã `paid`, Throttle IP | Cho phép chuyển `completed` khi còn trả hàng mở; đơn COD `completed` chưa đồng bộ `paid`; khách vẫn hủy được đơn online đã `paid`. | Khóa chuyển `completed` khi có trả hàng mở, đồng bộ `paid` cho COD, chặn hủy đơn online đã `paid`, thêm IP throttle & notifications (`a1ae4d1`). | **Fixed & Verified** (`BackendLogicFixesTest`) |
| **DEF-15** | Tiền-UAT | Medium | `setup.bat`, `setup.sh`, `docker/nginx/default.conf` | Script setup ghi đè `APP_KEY`, thiếu `db:seed` & `storage:link`; Nginx thiếu security headers. | Sửa script setup idempotent, thêm security headers & chặn dotfile trong Nginx (`0167166`). | **Fixed & Verified** (`nginx -t`, `setup.bat`) |

---

## 3. AI Development Log Minh bạch — Trang (M6)

> Bảng nhật ký ghi nhận trung thực các hạng mục có sử dụng AI hỗ trợ trong phạm vi phụ trách của thành viên **Trang (M6)**, luôn đi kèm bước **tự kiểm chứng thủ công / chạy thực tế** trước khi chốt kết quả.

| Giai đoạn / Mã CV | Nhiệm vụ thực hiện | Vai trò hỗ trợ của AI | Phần Trang (M6) tự rà soát & kiểm chứng | Kết quả & Bằng chứng |
| --- | --- | --- | --- | --- |
| **Sprint 2 (A-06 / A-07)** | Đặc tả yêu cầu, quản lý thành phần INCI/Alias & sản phẩm/SKU/ảnh cho Vendor và Admin | Hỗ trợ đối chiếu từ điển dữ liệu (`Beauty_Marketplace_Data_Dictionary_34_Bangg.docx`) với migration, soạn test cases và rà soát form/validation A-06/A-07 | Tự kiểm tra quy tắc giá `>= 0`, thứ tự ưu tiên từ điển dữ liệu, rà giao diện trên desktop `1440px` & mobile `375px`, kiểm chứng seed 22 INCI & 36 alias | Hoàn thành A-06/A-07, tích hợp qua nhánh `feature/a06-a07-product-ingredient-management` |
| **Sprint 3 (S3-15 / S3-16)** | Viết kiểm thử Checkout đa Vendor, FEFO, chống oversell & vòng đời đơn; lập Bug Log S3 | Đối chiếu yêu cầu test trong `PTUDW.xlsx`, bổ sung assertion hoa hồng & `idempotency_key`, đọc diff `006a8e9` để ghi nhận nguyên nhân lỗi `Builder`/`HasMany` | Tự kiểm tra diff `CheckoutAndFefoTest.php`, chạy trực tiếp trong Docker Compose và chụp ảnh kết quả xanh bàn giao | `98cf215`, `1403b07`, `c68ae23` hợp nhất vào `main` qua PR `#11` (`abecd53`): **6 ca PASS (134 assertions)** |
| **Sprint 4 (S4-12 / S4-13)** | Kiểm thử `SettlementService`, ma trận RBAC Admin/Vendor, `orders:complete` & rà soát bảo mật OWASP | Lập test fixture 3 đơn tính tay (Vendor A 750.000 ₫ / net 669.000 ₫; Vendor B 200.000 ₫ / net 170.000 ₫), quét mã nguồn kiểm tra XSS (`{!! !!}`), CSRF, SQLi, upload & RBAC | Tự đối chiếu kết quả tính tay của 3 đơn, xác nhận HTTP 500 trên SQLite với `LIKE ... ESCAPE` là lỗi tương thích driver khi tìm sản phẩm Admin | `SettlementAndAdminTest.php` (`feat/s4-12-s4-13-m6`, `ffbece8`), tổng S4 đạt 54 ca (417 assertions) trên nền tích hợp `641aca2` |
| **Sprint 5 (S5-18)** | Hoàn thiện `README.md` cuối cùng & kiểm chứng `database/schema.sql` | Rà soát các bước cài đặt máy sạch trong `README.md`, đối chiếu 13 migrations với `database/schema.sql` | Tự chạy `docker compose exec` kiểm chứng Pint (`217 files`), PHPUnit (`309 tests`) và import trực tiếp `schema.sql` vào DB tạm `schema_verify_s518` trên MySQL 8.0 | Nhánh `feat/s5-18-readme-schema` (`7110c2f`): `README.md` đồng bộ, `schema.sql` tạo sạch **35 bảng**, `0` lỗi |
| **Sprint 5 (S5-17)** | Tổng hợp Bằng chứng Kiểm thử, Bug Log & AI Development Log | Trích xuất số lượng ca kiểm thử thực tế từ output PHPUnit của 31 test suites, tổng hợp bảng Bug Log từ Sprint 3–5 và tiền-UAT | Tự đối chiếu từng số liệu với `UAT_REPORT.md`, `SPRINT_5_M3_CONCURRENCY_REPORT.md`, `S5-11_bien_ban_nghiem_thu.md` và log chạy thật trên Docker | Nhánh `feat/s5-17-test-bug-ai-logs` (`docs/SPRINT_5_M6_TEST_BUG_AI_LOG.md`) |
| **Sprint 5 (S5-16)** | Biên tập & định dạng Báo cáo tổng hợp Word (`.docx`) chuẩn Times New Roman 13pt | Sinh cấu trúc OOXML chuẩn A4, lề 3,5/2,0/2,5/2,5 cm, giãn dòng 1.5, TOC tự động và điền phần nội dung của M6 (Chương 1, mục 4.4, Kết luận & Hướng phát triển Sprint 6, Phụ lục) | Tự kiểm tra file `.docx` sinh ra ngoài repo tại `IS207/`, giữ nguyên vùng chờ ghép bài của M2/M3/M4/M5 | `Bao_Cao_Tong_Hop_BeautyPals_IS207.docx` tại `D:\UIT\Semester 5\IS207\` |
