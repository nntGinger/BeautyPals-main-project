# BeautyPals — Đồ án Lập trình ứng dụng Web

Ứng dụng Laravel, chạy bằng Docker với Nginx, PHP 8.4-FPM và MySQL 8.0. Hướng dẫn dưới đây dành cho môi trường phát triển local.

## Yêu cầu

- Git và Docker Desktop đang chạy (Windows nên bật WSL2).
- Cổng 8081 cho website, 3308 cho MySQL chưa bị ứng dụng khác chiếm.
- Node.js phù hợp Vite 8 nếu cần build frontend; máy nghiệm thu dùng Node 24.22.2. Không cần cài PHP/MySQL riêng trên Windows.

## Cài đặt lần đầu bằng PowerShell

Mở terminal tại thư mục `BeautyPals-main-project` của bản clone. Chỉ sao chép cấu hình nếu chưa có `.env`:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
docker compose up -d --build
docker compose exec app composer install --optimize-autoloader
```

Kiểm tra `.env`: `APP_NAME=BeautyPals`, `APP_DEBUG=false` (đổi sang `true` khi cần debug local), `APP_URL=http://localhost:8081`, `DB_CONNECTION=mysql`, `DB_HOST=db`, `DB_PORT=3306`, `DB_DATABASE=laravel`, `DB_USERNAME=root`, `DB_PASSWORD=root`. Đây là cấu hình local của compose, không dùng cho triển khai công khai. Session và cache mặc định dùng database.

Chỉ khi `APP_KEY` trong `.env` còn trống, tạo khóa một lần:

```powershell
docker compose exec app php artisan key:generate
```

Tiếp tục:

```powershell
docker compose exec app php artisan config:clear
docker compose exec app php artisan migrate
docker compose exec app php artisan catalog:check-schema
docker compose exec app php artisan db:seed
docker compose exec app php artisan storage:link
```

Nếu MySQL mới khởi động chưa sẵn sàng, xem `docker compose logs db`, đợi thông báo sẵn sàng rồi chạy lại migration. Nếu link đã tồn tại, không cần tạo lại.

Mở [BeautyPals local](http://localhost:8081). PHP chạy trong container nên không cần chạy `php artisan serve` trên Windows. Kết nối MySQL từ công cụ trên máy host dùng `127.0.0.1:3308`; từ container app dùng `db:3306`.

`setup.bat` (Windows) và `setup.sh` (Linux/macOS) hỗ trợ khởi tạo tự động (giữ nguyên `APP_KEY` nếu đã có, chạy `migrate`, `catalog:check-schema`, `db:seed` và tạo symlink `storage:link`).

## Chạy hằng ngày và cập nhật mã nguồn

```powershell
docker compose up -d
docker compose ps
```

Sau khi cập nhật `composer.lock`, chạy lại `composer install --optimize-autoloader` trong container. Sau thay đổi schema chạy `php artisan migrate` trong container. Thư viện Composer được lưu trong volume Linux `vendor_data`; thư mục vendor trên Windows không đại diện cho thư viện app đang sử dụng.

Dừng hệ thống:

```powershell
docker compose down
```

Lệnh trên giữ volume database. `docker compose down -v` xóa volume; `migrate:fresh` xóa bảng của DB đích, chỉ dùng khi chủ động muốn dựng lại dữ liệu. Seeder demo có thể cập nhật lại tài khoản và bản ghi demo; không dùng để giữ nguyên dữ liệu đã chỉnh sửa thủ công.

## Frontend

Các trang Blade hiện nạp CSS/JS public trực tiếp, gồm giao diện sản phẩm và ingredient; thao tác cơ bản không cần chạy Vite liên tục. Nếu cần dựng bundle frontend:

```powershell
npm.cmd ci
npm.cmd run build
```

Trên Linux/macOS dùng `npm` thay `npm.cmd`. Build hiện tải font qua fonts.bunny.net nên cần truy cập mạng. Cảnh báo thiếu `fontaine` cho font fallback là tùy chọn; lần build nghiệm thu vẫn thành công.

## Tài khoản demo

Chạy `db:seed` trước khi dùng. Mật khẩu chung: `Password123!`.

| Vai trò / tình huống | Email |
| --- | --- |
| Admin | admin@beautypals.test |
| Vendor đã duyệt | vendor@beautypals.test |
| Vendor cửa hàng thứ hai | vendor2@example.com |
| Customer | customer@beautypals.test |
| Vendor chờ duyệt | vendor.pending@beautypals.test |
| Customer bị khóa | locked@beautypals.test |

Khu vực chính:
- **Công khai (Guest & mọi vai trò):** `/` (Trang chủ), `/products` và `/products/{slug}` (Catalog & Chi tiết sản phẩm kèm thành phần INCI, tồn khả dụng theo lô), `/api/catalog/products` (API tìm kiếm/lọc UC04), `/vendor/register` (Đăng ký mở gian hàng).
- **Customer (`/customer`):** `/customer/cart` (Giỏ hàng gom theo gian hàng), `/customer/addresses` (Sổ địa chỉ giao hàng), `/customer/checkout` (Đặt hàng COD giữ chỗ FEFO & `idempotency_key`), `/customer/orders` (Theo dõi & hủy đơn), `/customer/return-requests` (Trả hàng), `/customer/payments/simulator` (Mô phỏng cổng thanh toán & callback ký HMAC-SHA256).
- **Vendor (`/vendor`):** `/vendor/products` (Sản phẩm & INCI), `/vendor/inventory` & `/vendor/inventory/create` (Nhập lô mới, xem & điều chỉnh tồn kho), `/vendor/orders` (Vòng đời xử lý đơn hàng), `/vendor/return-requests` (Duyệt, nhận & kiểm tra hoàn nhập đúng Batch gốc), `/vendor/settlements` (Kỳ đối soát doanh thu). Vendor chưa duyệt vào `/vendor/pending`.
- **Admin (`/admin`):** `/admin/vendors` (Duyệt gian hàng & tải giấy phép private), `/admin/ingredients` (Thành phần INCI/Alias), `/admin/products` (Duyệt sản phẩm), `/admin/orders` (Giám sát đơn toàn sàn), `/admin/users` (Khóa/mở tài khoản), `/admin/return-requests` (Xác nhận hoàn tiền), `/admin/settlements` (Chốt kỳ & đánh dấu chi trả), `/admin/audit-logs` (Nhật ký kiểm toán).
- **Chung (đã đăng nhập):** `/notifications` (Thông báo trong ứng dụng).

Đăng ký tạo Customer active, không nhận role/status từ trình duyệt. Tài khoản khóa bị từ chối đăng nhập và phiên đang hoạt động bị hủy ở request tiếp theo. Trang lỗi tùy chỉnh gồm `403`, `404` và `500`.

Đăng nhập sai 5 lần bị chặn 15 phút theo email, kèm bộ đếm email/IP; đăng nhập thành công reset các bộ đếm tương ứng. Cấu hình ở `config/auth.php`. Các ô mật khẩu có nút hiện/ẩn riêng.

## Quản lý sản phẩm và thành phần A-06/A-07

- Vendor: `/vendor/products` — danh sách grid 5 cột trên desktop, thu gọn theo màn hình; tạo, xem, sửa sản phẩm và các thuộc tính/SKU của cửa hàng mình.
- Form hỗ trợ thương hiệu, danh mục, giá, ảnh JPEG/PNG/WebP tối đa 5 MiB/ảnh và tổng tối đa 8 ảnh, tìm thành phần theo tên/alias, chọn và sắp xếp tối đa 100 thành phần. Giới hạn vẫn được kiểm tra ở server.
- Admin: `/admin/ingredients` — quản lý ingredient và alias; không xóa được ingredient đang gắn sản phẩm. `/admin/products` — lọc, xem và xét duyệt sản phẩm, lý do và lịch sử trạng thái.

| Người thao tác | Trạng thái đầu | Hành động | Trạng thái sau |
| --- | --- | --- | --- |
| Vendor sở hữu | Nháp / Bị từ chối / Đã ẩn | Gửi duyệt | Chờ duyệt |
| Admin | Chờ duyệt | Duyệt / Từ chối | Đã duyệt / Bị từ chối |
| Admin | Đã duyệt | Ẩn, nhập lý do | Đã ẩn |
| Admin | Đã ẩn | Hiện lại | Đã duyệt |

Từ chối và ẩn phải có lý do. Gửi duyệt/duyệt/hiện lại kiểm tra điều kiện dữ liệu và Vendor hợp lệ. Vendor sửa được sản phẩm ở mọi trạng thái của chính mình; lưu chỉnh sửa giữ nguyên trạng thái, slug và thông tin xét duyệt. Muốn gửi duyệt, lưu trước rồi bấm nút gửi duyệt riêng. Chỉ xóa sản phẩm nháp khi không có dữ liệu phụ thuộc; giao diện yêu cầu xác nhận trước khi xóa.

Seeder hiện tạo 22 ingredient, 36 alias, 9 sản phẩm, 10 tệp ảnh sản phẩm mẫu (tự sao chép từ `database/seeders/assets/products/` sang `storage/app/public/products/`) và 12 SKU. Một số sản phẩm demo trạng thái nháp/chờ duyệt chưa gắn đủ ingredient để phục vụ kiểm thử validation trước khi gửi duyệt/duyệt.

## Kiểm thử, UAT & Tài liệu kỹ thuật

```powershell
# Chạy toàn bộ bộ test tự động (PHPUnit)
docker compose exec app php artisan test

# Kiểm tra code style toàn bộ repo (Laravel Pint)
docker compose exec app ./vendor/bin/pint --test

# Kiểm tra lịch tác vụ nền (batches:expire & orders:complete, múi giờ Asia/Ho_Chi_Minh)
docker compose exec app php artisan schedule:list

# Kiểm tra route và log
docker compose exec app php artisan route:list
docker compose logs --tail=100 app webserver db
```

Log Laravel ở `storage/logs/laravel.log`. Nếu ảnh đã lưu nhưng không hiển thị, kiểm tra `storage:link`, file trong `storage/app/public` và quyền ghi `storage/bootstrap/cache`. Sau khi sửa cấu hình PHP ini, tạo lại app bằng `docker compose up -d --force-recreate app`.

### Trạng thái kiểm chứng hiện tại (nền `main` `8cb85e1`, cập nhật 09/12/2026)
- **PHPUnit:** `309 passed (2152 assertions), 0 failed` (31 test suites trong `tests/Unit` & `tests/Feature`, phủ xác thực/RBAC, duyệt Vendor & giấy phép private, INCI/Catalog/UC04, tồn kho theo lô & FEFO, đặt hàng đa nhà bán & hủy đơn, thanh toán HMAC-SHA256, vòng đời đơn & `orders:complete`, trả hàng/hoàn kho/hoàn tiền, thông báo, đối soát tài chính & Audit Log, Catalog Web UI & Sổ địa chỉ).
- **Laravel Pint:** `217/217` file PHP đạt chuẩn (`./vendor/bin/pint --test` PASS).
- **CI GitHub Actions (`.github/workflows/ci.yml`):** chạy tự động Pint, `migrate:fresh --seed`, `catalog:check-schema` và PHPUnit trên **MySQL 8.0** + SQLite.
- **Lược đồ SQL (`database/schema.sql`):** đã đồng bộ với toàn bộ 13 Laravel migrations và kiểm chứng import sạch trực tiếp trên MySQL 8.0 (đủ **35 bảng**, gồm các bảng cốt lõi, các bảng mở rộng `vouchers`, `voucher_redemptions`, `reviews`, `wishlists`, `return_requests`, `return_items`, `return_refund_confirmations`, `notifications`, các cột `net_payable`, `stock_movements.reason` và 4 index tối ưu truy vấn).
- **Tài liệu nghiệm thu & kiểm thử chính trong `docs/`:**
  - `docs/UAT_CHECKLIST.md` & `docs/UAT_REPORT.md` — 49 kịch bản UAT cho 4 vai trò và báo cáo kết quả kiểm chứng kèm Defect Log (`DEF-01`–`DEF-15`).
  - `docs/reconciliation/S5-11_bien_ban_nghiem_thu.md` & `S5-11_bang_tinh_tay.xlsx` — đối soát hoa hồng & settlement sai số 0 ₫.
  - `docs/SPRINT_5_M3_CONCURRENCY_REPORT.md` & `tests/Load/` — kiểm thử đồng thời chống oversell & idempotency trên MySQL 8.0.
  - `docs/SPRINT_3_M6_BUG_LOG.md`, `docs/SPRINT_3_M6_AI_DEVELOPMENT_LOG.md` & `docs/SPRINT_5_M3_BUG_LOG.md` — nhật ký lỗi thực tế và nhật ký sử dụng AI.
  - `docs/UC04_ACCEPTANCE.md`, `docs/SPRINT_3_M2_TEST_GUIDE.md`, `docs/SPRINT_5_M2_CATALOG_INVENTORY.md`.
