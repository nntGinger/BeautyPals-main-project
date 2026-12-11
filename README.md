# BeautyPals — Đồ án Lập trình ứng dụng Web

BeautyPals là sàn thương mại điện tử mỹ phẩm đa nhà bán. Môi trường local chạy Laravel với Nginx, PHP 8.4-FPM và MySQL 8.0 qua Docker Compose.

## Yêu cầu

- Git và Docker Desktop đang chạy với Linux containers. Trên Windows, dùng WSL 2 và mở PowerShell tại thư mục chứa bản clone.
- Cổng máy host `8081` cho ứng dụng và `3308` cho MySQL. Lần cài đầu cần tải image và các gói Composer.
- PHP, Composer và MySQL chạy trong container. Node.js chỉ cần cho bước build frontend tùy chọn ở dưới.

## Cài đặt lần đầu bằng PowerShell

### 1. Clone repo và tạo cấu hình

```powershell
git clone https://github.com/nntGinger/BeautyPals-main-project.git
Set-Location BeautyPals-main-project
Copy-Item .env.example .env
```

Với cấu hình Compose mặc định, `.env.example` đã đặt `APP_URL=http://localhost:8081` và `DB_CONNECTION=mysql`. Ứng dụng kết nối đến `db:3306`, database `laravel`, với tài khoản `root` và mật khẩu local `root`. Công cụ MySQL trên máy host kết nối qua `127.0.0.1:3308`. Session và cache dùng database.

### 2. Khởi động PHP và MySQL, cài dependency

```powershell
docker compose up -d --build db app
docker compose exec -T -e COMPOSER_PROCESS_TIMEOUT=0 app composer install --no-interaction --prefer-dist --optimize-autoloader
docker compose exec -T app php artisan key:generate
docker compose exec -T app sh -c 'chown -R www-data:www-data storage bootstrap/cache && chmod -R ug+rwx storage bootstrap/cache'
```

Tạo `APP_KEY` một lần trên bản cài mới. Với bản cài đã có dữ liệu, giữ `.env` và khóa hiện có. Đợi MySQL sẵn sàng trước bước 3. Có thể theo dõi bằng `docker compose logs --tail=30 db` hoặc chạy lệnh sau và đợi kết quả `1`.

```powershell
docker compose exec -T db sh -c 'echo SELECT 1 | MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql --protocol=TCP -h 127.0.0.1 -uroot -D laravel -N'
```

### 3. Tạo bảng, nạp dữ liệu mẫu và mở ứng dụng

```powershell
docker compose exec -T app php artisan config:clear
docker compose exec -T app php artisan migrate
docker compose exec -T app php artisan catalog:check-schema
docker compose exec -T app php artisan db:seed
docker compose exec -T app php artisan storage:link
docker compose up -d webserver scheduler
docker compose ps
```

Mở [BeautyPals local](http://localhost:8081), vào [catalog](http://localhost:8081/products) để kiểm tra ảnh mẫu và đăng nhập bằng một [tài khoản demo](#tài-khoản-demo). Nếu đã có liên kết `public/storage` đúng đích, có thể bỏ qua bước `storage:link` khi chạy lại. Nếu Compose báo cổng đang bận, dừng dịch vụ đang dùng cổng đó hoặc chỉnh cổng host rồi cập nhật `APP_URL` theo cổng web mới.

Có thể dùng `setup.bat` trên Windows hoặc `bash setup.sh` trên Linux/macOS từ thư mục repo để tự động hóa các bước khởi tạo.

## Import lược đồ MySQL độc lập

Luồng cài ứng dụng ở trên dùng Laravel migrations để tạo cả bảng nghiệp vụ và bảng hạ tầng. [`database/schema.sql`](database/schema.sql) chứa DDL của 35 bảng nghiệp vụ, dùng để xem hoặc kiểm tra lược đồ trên một database trống riêng. File SQL chỉ tạo cấu trúc và không nạp tài khoản demo. Laravel migrations quản lý thêm các bảng phiên, cache, hàng đợi, đặt lại mật khẩu và lịch sử migration.

Ví dụ import vào database `beautypals_schema_preview` trong MySQL của Compose. Nếu database đó đã tồn tại, chọn tên mới. Giữ `DB_DATABASE=laravel` cho ứng dụng cài bằng migrations.

```powershell
docker compose cp database/schema.sql db:/tmp/beautypals-schema.sql
docker compose exec -T db sh -ec 'export MYSQL_PWD=$MYSQL_ROOT_PASSWORD; echo CREATE DATABASE beautypals_schema_preview | mysql -uroot && mysql -uroot beautypals_schema_preview < /tmp/beautypals-schema.sql'
```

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

Log Laravel ở `storage/logs/laravel.log`. Nếu ảnh đã lưu nhưng không hiển thị, kiểm tra liên kết `public/storage`, file trong `storage/app/public` và quyền ghi `storage` cùng `bootstrap/cache`. Sau khi sửa cấu hình PHP ini, tạo lại app bằng `docker compose up -d --force-recreate app`.

### Kiểm chứng bàn giao Sprint 6

Ngày 10/12/2026, bản clone từ `8cb85e1` chạy với Docker Compose, PHP 8.4.28, MySQL 8.0.46 và volume mới. Cả 13 migrations, seed demo và `catalog:check-schema` đều chạy thành công. Trang chủ, catalog và cả 10 ảnh sản phẩm mẫu trả HTTP 200. Ba tài khoản Admin, Vendor và Customer đăng nhập được và vào đúng trang theo vai trò.

Import `database/schema.sql` trên một database MySQL trống riêng tạo đủ **35 bảng nghiệp vụ**. Định nghĩa bảng, index và ràng buộc khớp với bản chạy migrations sau khi chuẩn hóa bộ đếm `AUTO_INCREMENT` và cách MySQL hiển thị charset. Các mục đối chiếu gồm bảng `return_refund_confirmations`, các cột `settlements.net_payable` và `stock_movements.reason`, cùng bốn index từ S5-04. Metadata của **301 cột** khớp, gồm kiểu dữ liệu, giá trị mặc định, khả năng nhận `NULL`, charset và collation. Laravel tạo thêm **8 bảng hạ tầng** khi chạy migrations.

Lượt chạy lại toàn bộ PHPUnit trên bản clone với SQLite `:memory:` đạt **309 tests, 2.152 assertions**, exit code 0.

### Hồ sơ kiểm thử

- Hồ sơ S5-17 ghi lần chạy ngày 09/12/2026 trên `8cb85e1` đạt **309 tests, 2.152 assertions, 0 failed** với Docker PHP 8.4 và SQLite `:memory:`. Pint ghi nhận 217/217 file đạt. [Hồ sơ S5-17](docs/SPRINT_5_M6_TEST_BUG_AI_LOG.md) · [Phụ lục Sprint 6 của Trang](docs/SPRINT_6_M6_TEST_APPENDIX.md)
- GitHub Actions kiểm tra Pint, dựng và seed schema trên MySQL 8.0, chạy toàn bộ PHPUnit trên MySQL và chạy một nhóm test lõi trên SQLite. [CI workflow](.github/workflows/ci.yml)
- Hồ sơ của 49 kịch bản UAT. [Checklist UAT](docs/UAT_CHECKLIST.md) · [Báo cáo UAT và Defect Log](docs/UAT_REPORT.md)
- Bằng chứng kiểm thử chuyên đề. [Đối soát S5-11](docs/reconciliation/S5-11_bien_ban_nghiem_thu.md) · [Bảng đối soát tính tay](docs/reconciliation/S5-11_bang_tinh_tay.xlsx) · [Kiểm thử đồng thời](docs/SPRINT_5_M3_CONCURRENCY_REPORT.md) · [Kiểm thử UC04](docs/UC04_ACCEPTANCE.md) · [Catalog và tồn kho S5](docs/SPRINT_5_M2_CATALOG_INVENTORY.md)
- Nhật ký lỗi và sử dụng AI theo sprint. [Bug Log S3](docs/SPRINT_3_M6_BUG_LOG.md) · [AI Development Log S3](docs/SPRINT_3_M6_AI_DEVELOPMENT_LOG.md) · [Bug Log S5](docs/SPRINT_5_M3_BUG_LOG.md)
