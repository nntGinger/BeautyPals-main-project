# BeautyPals — Sàn Thương Mại Điện Tử Mỹ Phẩm Đa Nhà Bán

> **Đồ án môn Phát triển Ứng dụng Web (`IS207.R11`) — Nhóm 8**<br>
> **Giảng viên hướng dẫn:** ThS. Tạ Việt Phương<br>
> **Stack công nghệ:** PHP 8.4 (Laravel — MVC + Service/Policy/FormRequest/Enum) · MySQL 8.0 · Nginx · Docker Compose · HTML5/CSS3/Vanilla JS

BeautyPals là sàn thương mại điện tử mỹ phẩm đa nhà bán (Multi-Vendor Marketplace) tập trung vào **minh bạch bảng thành phần chuẩn INCI/Alias**, **quản lý tồn kho theo lô & hạn sử dụng chuẩn FEFO** (*First Expired, First Out*), **tách đơn đa gian hàng chống oversell**, **mô phỏng cổng thanh toán ký chữ ký HMAC-SHA256**, **trả hàng – hoàn nhập đúng batch gốc – hoàn tiền** và **đối soát hoa hồng sai số 0 ₫**.

---

## 1. Thành viên Nhóm 8 & Liên kết Dự án

| Mã TV | Họ và tên | MSSV | Vai trò chính |
| :---: | :--- | :---: | :--- |
| **M1** | Nguyễn Nữ Trà Giang | `24520418` | Trưởng nhóm · Điều phối · Auth/RBAC, Checkout, UI Storefront |
| **M2** | Trần Nhụy Tam Tử Phục | `24521400` | Sản phẩm & Thành phần INCI, Tồn kho theo lô, Quy trình Trả hàng |
| **M3** | Nguyễn Tiến Đạt | `24520285` | Đăng ký/Duyệt Vendor, Vòng đời đơn hàng, Kiểm thử đồng thời MySQL |
| **M4** | Nguyễn Vũ Duy | `24520394` | Catalog/UC04, Đối soát Tài chính (Settlement), Thống kê Vendor |
| **M5** | Nguyễn Hoàng Thanh Ngân | `24521129` | Design System, Responsive UI/UX, Thông báo, Trải nghiệm Khách hàng |
| **M6** | Nguyễn Thụy Vân Trang | `24521818` | QA Lead · PHPUnit/UAT, Giám sát Admin, Audit Log & Tài liệu |

- **Repository GitHub:** [BeautyPals-main-project](https://github.com/nntGinger/BeautyPals-main-project)
- **Môi trường Demo Local:** `http://localhost:8081` (Docker Compose)
- **URL Triển khai Trực tuyến (Staging/Production):** *(Đang chạy demo ổn định qua Docker local; cập nhật URL khi triển khai staging)*
- **Trang tổng hợp dự án (Project Hub):** *(Cập nhật liên kết Notion / GitHub Pages chung của Nhóm 8 trước khi nộp)*

---

## 2. Cấu trúc Project (MVC + Kiến trúc phân lớp)

```text
MainProject/
├── app/
│   ├── Console/Commands/         # Tác vụ nền: batches:expire, orders:complete, catalog:check-schema
│   ├── Enums/                    # OrderStatus, PaymentStatus, ReturnStatus, VendorStatus...
│   ├── Exceptions/               # CartException, PaymentException, InvalidTransitionException...
│   ├── Http/
│   │   ├── Controllers/          # Phân tách theo vai trò: Admin/, Vendor/, Customer/, Catalog/, Auth/
│   │   ├── Middleware/           # EnsureAccountActive, EnsureUserRole, EnsureVendorApproved
│   │   └── Requests/             # FormRequest kiểm tra dữ liệu đầu vào phía server
│   ├── Mail/                     # OrderStatusChangedMail (queued email sau DB::afterCommit)
│   ├── Models/                   # Eloquent Models (User, Vendor, Product, Sku, Batch, Order, Voucher...)
│   ├── Observers/                # AuditableObserver tự động ghi audit_logs
│   ├── Policies/                 # Phân quyền sở hữu dữ liệu phía server (403)
│   ├── Services/                 # Tầng nghiệp vụ lõi: CartService, CheckoutService, OrderStatusService,
│   │                             # PaymentService, VoucherService, SettlementService, CommissionService,
│   │                             # ReturnRequestService, Catalog/ProductSearchService & ProductCardEnricher,
│   │                             # Inventory/ReservationService, InventoryService, BatchService
│   └── Support/                  # InventoryDate (Asia/Ho_Chi_Minh), MediaUrl (cache ảnh nội bộ)
├── database/
│   ├── migrations/               # 15 file Laravel migrations (gồm địa chỉ hậu sáp nhập)
│   ├── seeders/                  # Dữ liệu demo đầy đủ (User, Vendor, Product, INCI, Batch, Order, Voucher)
│   └── schema.sql                # Lược đồ SQL thuần đồng bộ đủ 35 bảng (đã kiểm chứng trên MySQL 8.0)
├── docker/                       # Cấu hình Nginx (security headers) & PHP 8.4-FPM
├── docs/                         # Tài liệu kiểm thử, nghiệm thu & phát triển
│   ├── AI_DEVELOPMENT_LOG.md     # Nhật ký sử dụng AI theo mẫu 6 cột (Mục 2.6.1)
│   ├── UAT_CHECKLIST.md          # 58 kịch bản UAT & Phân công Review Frontend song song 6 người
│   ├── UAT_REPORT.md             # Báo cáo kết quả UAT & Defect Log (DEF-01 → DEF-19)
│   ├── SPRINT_5_M3_CONCURRENCY_REPORT.md
│   ├── reconciliation/           # Biên bản & bảng tính tay đối soát sai số 0 ₫ (S5-11)
│   └── reports/                  # Báo cáo Sprint 1–6 & Báo cáo Final Đồ án (.docx)
├── public/
│   ├── css/                      # fonts.css, beautypals.css, sellzy-theme.css, home.css
│   ├── fonts/                    # 24 tệp woff2 font Be Vietnam Pro (self-hosted 100% offline)
│   ├── images/                   # Ảnh hero/promo WebP & logo 8 thương hiệu chính hãng
│   └── js/                       # cart-ajax.js, quick-buy-modal.js, search-suggest.js, wishlist-toggle.js...
├── resources/views/              # 67 template Blade: layouts/, partials/, components/, auth/, catalog/,
│                                 # stores/, customer/, vendor/, admin/, returns/, notifications/, errors/
├── routes/                       # web.php (124 routes), uc04_catalog.php, console.php (Scheduler)
├── tests/                        # 33 file test PHPUnit (Feature + Unit) & Load concurrency scripts
├── .github/workflows/ci.yml      # GitHub Actions CI: Laravel Pint + Migrate/Seed + PHPUnit trên MySQL 8.0
├── docker-compose.yml            # Stack: Nginx (8081) + PHP 8.4-FPM + MySQL 8.0 (3308)
└── setup.bat / setup.sh          # Script khởi tạo tự động an toàn (idempotent)
```

---

## 3. Yêu cầu & Hướng dẫn Cài đặt, Chạy hệ thống

### 3.1. Yêu cầu môi trường
- Git và **Docker Desktop** đang chạy (Windows khuyến nghị bật WSL2).
- Cổng `8081` (Website) và `3308` (MySQL host) chưa bị ứng dụng khác chiếm.
- Không cần cài riêng PHP hay MySQL trên Windows; mọi lệnh chạy trực tiếp trong container Docker.

### 3.2. Cài đặt lần đầu bằng PowerShell (hoặc chạy nhanh `setup.bat` / `setup.sh`)

```powershell
# 1. Tạo file .env từ mẫu (chỉ tạo nếu chưa có)
if (-not (Test-Path .env)) { Copy-Item .env.example .env }

# 2. Dựng container Nginx + PHP 8.4-FPM + MySQL 8.0
docker compose up -d --build

# 3. Cài đặt thư viện Composer trong container
docker compose exec app composer install --optimize-autoloader

# 4. Tạo APP_KEY (chỉ chạy một lần khi APP_KEY đang trống)
docker compose exec app php artisan key:generate

# 5. Khởi tạo CSDL, kiểm tra schema, nạp dữ liệu mẫu và tạo storage symlink
docker compose exec app php artisan config:clear
docker compose exec app php artisan migrate
docker compose exec app php artisan catalog:check-schema
docker compose exec app php artisan db:seed
docker compose exec app php artisan storage:link
```

> **Cấu hình `.env` mẫu (Docker local):**<br>
> `APP_NAME=BeautyPals`, `APP_DEBUG=false` *(đổi sang `true` khi cần debug local)*, `APP_URL=http://localhost:8081`, `DB_CONNECTION=mysql`, `DB_HOST=db`, `DB_PORT=3306`, `DB_DATABASE=laravel`, `DB_USERNAME=root`, `DB_PASSWORD=root`. *(Cấu hình local chỉ dùng cho phát triển/demo, không dùng cho triển khai công khai; file `.env` không được commit lên Git).*

Mở trình duyệt tại: **[http://localhost:8081](http://localhost:8081)**<br>
*(Kết nối MySQL từ máy host dùng `127.0.0.1:3308`; từ container app dùng `db:3306`).*

### 3.3. Lệnh vận hành hằng ngày & dựng lại dữ liệu mẫu

```powershell
docker compose up -d                              # Bật hệ thống
docker compose ps                                 # Kiểm tra trạng thái container
docker compose down                               # Dừng hệ thống (giữ nguyên dữ liệu DB)
docker compose exec app php artisan migrate:fresh --seed   # Làm mới toàn bộ dữ liệu demo
```

### 3.4. Giao diện & Tài nguyên tĩnh
Toàn bộ giao diện sử dụng CSS/JS tĩnh trong `public/css/` và `public/js/` kết hợp bộ font **Be Vietnam Pro** self-hosted 100% cục bộ (`public/fonts/*.woff2` + `public/css/fonts.css`) — **không phụ thuộc CDN bên ngoài**, hiển thị sắc nét tiếng Việt kể cả khi chạy offline. Các ảnh banner/hero trang chủ được tối ưu chuẩn WebP.

---

## 4. Tài khoản Demo & Dữ liệu Mẫu

Chạy `php artisan db:seed` trước khi sử dụng. **Mật khẩu chung:** `Password123!`.

| Vai trò / Trạng thái | Email | Ghi chú sử dụng |
| :--- | :--- | :--- |
| **Admin** | `admin@beautypals.test` | Quản trị toàn sàn (`/admin` — Sidebar Shell riêng) |
| **Customer 1 (Active)** | `customer@beautypals.test` | Có sẵn 2 địa chỉ, đơn `ORD-2026-1001` (`completed`), `1002` (đa shop), `1004` (VNPay) |
| **Customer 2 (Active)** | `customer2@example.com` | Kiểm thử cách ly dữ liệu khách hàng (`ORD-2026-1003`) |
| **Customer bị khóa** | `locked@beautypals.test` | Trạng thái `locked` — kiểm thử chặn đăng nhập |
| **Vendor 1 (Approved)** | `vendor@beautypals.test` | *BeautyPals Official Store* (có sẵn lô FEFO `LOT-2026-001`, `LOT-2026-002`) |
| **Vendor 2 (Approved)** | `vendor2@example.com` | *An Minh Cosmetics Store* — kiểm thử đa nhà bán & phân quyền |
| **Vendor chờ duyệt** | `vendor.pending@beautypals.test` | *Pending Glow Shop* — chỉ vào được `/vendor/pending` |
| **Vendor bị từ chối** | `vendor.rejected@example.com` | *Fake Brand Store* — kiểm thử xem lý do & nộp lại hồ sơ |

**Mã giảm giá (Voucher) mẫu có sẵn:**

| Mã Voucher | Loại | Giá trị giảm | Đơn tối thiểu | Trạng thái |
| :--- | :--- | :--- | ---: | :---: |
| `WELCOME50` | Giảm cố định | `50.000 ₫` | `200.000 ₫` | `active` |
| `BEAUTY10` | Giảm phần trăm | `10%` *(tối đa `100.000 ₫`)* | `300.000 ₫` | `active` |
| `FREESHIP` | Giảm cố định | `30.000 ₫` | `150.000 ₫` | `active` |
| `FREESHIP30K` | Giảm cố định | `30.000 ₫` | `100.000 ₫` | `active` |
| `EXPIRED20` | Giảm cố định | `20.000 ₫` | `100.000 ₫` | `expired` *(test lỗi)* |

---

## 5. Các phân hệ & Route chức năng chính (`124 routes`)

- **Công khai (Guest & mọi vai trò):**
  - `/` (Trang chủ BeautyPals: Hero slider, vòng tròn danh mục, carousel pastel, marquee thương hiệu, thẻ sản phẩm 2 nút + Pop-up chọn phân loại `#bp-quick-buy-modal`).
  - `/products` & `/products/{slug}` (Danh mục, tìm kiếm theo tên/thương hiệu/hoạt chất **INCI & Alias**, Filter Chips, chi tiết sản phẩm có bảng INCI, tồn kho theo lô, đánh giá sao, 2 nút `Thêm vào giỏ` & `Mua ngay`).
  - `/stores/{vendor}` (Trang gian hàng công khai), `/search/suggest` (Gợi ý tìm kiếm tự động), `/api/catalog/products` (API UC04), `/sitemap.xml` (SEO).
  - `/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/vendor/register`.
- **Khách hàng (`/customer`):**
  - `/customer` (Dashboard, cập nhật hồ sơ & đổi mật khẩu), `/customer/wishlist` (Danh sách yêu thích AJAX).
  - `/customer/addresses` (Sổ địa chỉ theo đơn vị hành chính **Địa chỉ mới** hậu sáp nhập + trường *Địa chỉ trước khi sáp nhập*).
  - `/customer/cart` (Giỏ hàng đa gian hàng, ảnh thật, stepper `+ / −`, **checkbox chọn món thanh toán một phần**).
  - `/customer/checkout` (Tách riêng luồng **Mua ngay** `?sku_ids[]=...`, áp **Voucher** xem trước AJAX, chọn **COD** / **Cổng mô phỏng** / **VNPay** / **MoMo**, giữ chỗ FEFO & `idempotency_key`).
  - `/customer/payments/simulator` & `/customer/payments/{id}/gateway` (Mô phỏng callback thanh toán ký **HMAC-SHA256**).
  - `/customer/orders` (Tiến trình 4 bước từng đơn con, hủy đơn, gửi đánh giá sao trên đơn `completed`), `/customer/return-requests`.
- **Nhà bán hàng (`/vendor`):**
  - `/vendor` (Dashboard doanh thu 7 ngày, Top SKU & **cảnh báo lô cận hạn FEFO ≤ 30 ngày**).
  - `/vendor/products` (CRUD sản phẩm, đa SKU, ảnh & tra cứu thành phần INCI/Alias, gửi duyệt).
  - `/vendor/inventory` & `/vendor/inventory/create` (Nhập lô mới, xem & điều chỉnh tồn kho, lịch sử `stock_movements`).
  - `/vendor/orders` (Vòng đời `pending → confirmed → packed → shipped → delivered → completed` / `rejected`, gửi email qua queue).
  - `/vendor/return-requests` (Duyệt, nhận hàng & kiểm định hoàn nhập đúng Batch gốc), `/vendor/settlements` (+ xuất CSV UTF-8 `/export`).
- **Quản trị viên (`/admin` — Admin Sidebar Shell riêng):**
  - `/admin` (KPI toàn sàn), `/admin/vendors` (Duyệt/khóa & tải giấy phép private), `/admin/products` (Kiểm duyệt sản phẩm), `/admin/ingredients` (Quản lý INCI/Alias), `/admin/reviews` (Ẩn/hiện đánh giá), `/admin/orders`, `/admin/users` (Khóa/mở tài khoản, chặn tự khóa), `/admin/return-requests` (Xác nhận hoàn tiền), `/admin/settlements` (Chốt kỳ & đánh dấu chi trả), `/admin/audit-logs`.
- **Chung (đã đăng nhập):** `/notifications` (Thông báo trong ứng dụng & badge chưa đọc).

---

## 6. Kiểm thử, Chất lượng Mã nguồn & Tài liệu Nghiệm thu

```powershell
# Chạy toàn bộ bộ test tự động (PHPUnit)
docker compose exec app php artisan test

# Kiểm tra code style toàn bộ repo (Laravel Pint)
docker compose exec app ./vendor/bin/pint --test

# Kiểm tra lịch tác vụ nền (batches:expire & orders:complete, múi giờ Asia/Ho_Chi_Minh)
docker compose exec app php artisan schedule:list

# Kiểm tra lược đồ CSDL & danh sách route
docker compose exec app php artisan catalog:check-schema
docker compose exec app php artisan route:list
```

### Trạng thái kiểm chứng hiện tại (cập nhật 08/12/2026)
- **PHPUnit:** **`343 passed (2.812 assertions), 0 failed`** trên **33 file test** (phủ xác thực/RBAC/quên mật khẩu, duyệt Vendor & giấy phép private, INCI/Alias & Catalog/Storefront, tồn kho theo lô & FEFO, chọn món giỏ hàng/Mua ngay tách giỏ/Voucher/hoàn lượt khi hủy & từ chối, thanh toán HMAC-SHA256, vòng đời đơn & email queued, trả hàng/hoàn kho/hoàn tiền, đánh giá/wishlist, đối soát CSV, Audit Log & E2E).
- **Laravel Pint:** **PASS (`0` lỗi)**.
- **CI GitHub Actions ([.github/workflows/ci.yml](.github/workflows/ci.yml)):** tự động chạy Pint, `migrate:fresh --seed`, `catalog:check-schema` và PHPUnit trên **MySQL 8.0** + SQLite.
- **Lược đồ SQL ([database/schema.sql](database/schema.sql)):** đồng bộ toàn bộ **15 Laravel migrations** (35 bảng, gồm `addresses.district` nullable & `pre_merger_address` / `legacy_address`, `return_refund_confirmations`, `net_payable`, `stock_movements.reason`).
- **Tài liệu đồ án & kiểm chứng trong `docs/`:**
  - [docs/AI_DEVELOPMENT_LOG.md](docs/AI_DEVELOPMENT_LOG.md) — Nhật ký sử dụng AI đúng mẫu 6 cột (Mục 2.6.1 & 2.6.2).
  - [docs/UAT_CHECKLIST.md](docs/UAT_CHECKLIST.md) — 58 kịch bản UAT & Bảng phân công Review Frontend song song 6 thành viên.
  - [docs/UAT_REPORT.md](docs/UAT_REPORT.md) — Báo cáo kết quả UAT & Defect Log (`DEF-01` → `DEF-19`).
  - [docs/reconciliation/S5-11_bien_ban_nghiem_thu.md](docs/reconciliation/S5-11_bien_ban_nghiem_thu.md) & `S5-11_bang_tinh_tay.xlsx` — đối soát hoa hồng & settlement sai số `0 ₫`.
  - [docs/SPRINT_5_M3_CONCURRENCY_REPORT.md](docs/SPRINT_5_M3_CONCURRENCY_REPORT.md) & `tests/Load/` — kiểm thử đồng thời chống oversell trên MySQL 8.0.
  - `docs/reports/Bao_Cao_Final_Do_An_BeautyPals.docx` — Báo cáo tổng kết đồ án Final theo đúng cấu trúc Mục 3.12.
