# Tài Liệu Kiểm Thử Chấp Nhận Người Dùng (UAT) & Phân Công Review Frontend — BeautyPals

> **Dự án:** BeautyPals — Sàn thương mại điện tử mỹ phẩm đa nhà bán (IS207 — Lập trình ứng dụng Web · Nhóm 8)<br>
> **Giảng viên hướng dẫn:** ThS. Tạ Việt Phương<br>
> **Phiên bản đối chiếu:** Nhánh `main` — đã hoàn thiện Sprint 1–6, tái thiết kế giao diện Storefront & Admin Shell, địa chỉ hậu sáp nhập, đánh giá/wishlist/voucher/thanh toán trực tuyến mô phỏng, thẻ sản phẩm 2 nút (`Thêm vào giỏ` + `Mua ngay`) kèm pop-up chọn phân loại, tách luồng Mua ngay/chọn món giỏ hàng và tìm kiếm hoạt chất INCI/Alias<br>
> **Môi trường kiểm thử:** Local Docker (`http://localhost:8081`, Nginx + PHP 8.4-FPM + MySQL 8.0)<br>
> **Tài liệu báo cáo kết quả đi kèm:** [UAT_REPORT.md](UAT_REPORT.md)<br>
> **Phiên bản đối chiếu:** Nhánh `main` tại `cb9a676` (12/12/2026)<br>
> **Ngày cập nhật:** 12/12/2026

---

## 1. Mục tiêu & Tiêu chí Chấp nhận (Exit Criteria)

Tài liệu này dùng để kiểm thử thủ công đầu-cuối (End-to-End User Acceptance Testing) theo góc nhìn của **4 vai trò** (`Guest`, `Customer`, `Vendor`, `Admin`) trên giao diện web và các lệnh tác vụ nền thực tế, đồng thời phân công **Review Frontend song song cho 6 thành viên** không chồng chéo, không phải chờ nhau.

**Điều kiện đạt UAT:**
1. **100%** các kịch bản mức **Nghiêm trọng (Critical / P0)** đạt **PASS** (Đăng nhập/RBAC, Duyệt Vendor & Sản phẩm, INCI/Catalog, FEFO/Đặt hàng/Chọn món/Mua ngay/Voucher/Hủy đơn, Vòng đời đơn hàng, Đối soát tài chính, Trả hàng & Hoàn tiền).
2. Không còn lỗi mức **High/Blocker** chưa được khắc phục; không phát sinh lỗi `HTTP 500`, không rò rỉ stack trace.
3. Số liệu tồn kho (`qty_on_hand`, `qty_reserved`) và tiền tệ (`subtotal`, `discount_total`, `commission_amount`, `refund_total`, `net_payout`, `refund_amount`) khớp tuyệt đối (**dung sai 0 ₫**).
4. Toàn bộ bộ kiểm thử tự động song song đi kèm (`php artisan test`) đạt **100% PASS** (`343 passed / 2.812 assertions`, `33` file test) và chuẩn hóa code (`php vendor/bin/pint --test`) đạt **PASS (`0` lỗi)**.

---

## 2. Phân công Thực hiện UAT & Review Frontend Song Song (Nhóm 8 — M1 đến M6)

### 2.1. Phân công Review Frontend Song Song cho 6 Thành Viên *(Không chồng chéo · Không chờ nhau)*

Mục tiêu của bảng phân công này là để **cả 6 thành viên mở `http://localhost:8081` cùng một lúc và review trọn vẹn 67 màn hình/partial giao diện** mà:
- **Không chồng chéo màn hình/thành phần:** mỗi URL và mỗi file Blade thuộc về duy nhất **1 thành viên**.
- **Không chờ nhau (Zero Blocking):** mỗi thành viên dùng một **tài khoản/phiên trình duyệt tách biệt hoàn toàn** trên dữ liệu mẫu đã có sẵn sau khi `migrate:fresh --seed`, không phụ thuộc thao tác của người khác.

| Thành viên | MSSV | Gói Review Frontend (Độc quyền) | Màn hình / URL phụ trách | Tài khoản sử dụng *(độc lập)* | Trọng tâm kiểm tra Frontend (`375 / 768 / 1280px`) |
| :--- | :---: | :--- | :--- | :--- | :--- |
| **M1 — Nguyễn Nữ Trà Giang** | `24520418` | **FE-1: Trang chủ, Shell Storefront Chung, SEO & Trang lỗi** | `/` (Home), Header 3 tầng, Dropdown danh mục, Live Search Suggest, Footer + dải chính sách 4 cột, `/404`, `/403`, `500`, `/sitemap.xml` | **Guest** *(ẩn danh, chỉ đọc — không sửa DB)* | Hero slider 3 slide (ảnh người mẫu WebP, mũi tên, chấm tròn, tự trượt), vòng tròn danh mục, 3 carousel cắt góc pastel, banner bất đối xứng 4/8, tab lọc *"Sản phẩm của chúng tôi"*, Bento 3 cột, marquee 8 logo thương hiệu tự chạy, menu mobile, điều hướng bàn phím dropdown (`Arrow/Esc`), hiển thị tiếng Việt font `Be Vietnam Pro`, không lặp footer. |
| **M2 — Trần Nhụy Tam Tử Phục** | `24521400` | **FE-2: Xác thực, Tài khoản Cá nhân, Địa chỉ Hậu Sáp Nhập & Yêu thích** | `/register`, `/login`, `/forgot-password`, `/reset-password/{token}`, `/customer` (Dashboard + Hồ sơ + Đổi mật khẩu), `/customer/addresses`, `/customer/wishlist` | **Tự đăng ký mới** (VD: `fe-m2@beautypals.test`) | Form đăng ký/đăng nhập (nút hiện/ẩn mật khẩu, đếm ngược khóa sai 5 lần trên chính email tự tạo), luồng quên/đặt lại mật khẩu, form **Địa chỉ mới** (đã bỏ bắt buộc Quận/Huyện + có ô **Địa chỉ trước khi sáp nhập** + chú thích rõ ràng), đổi địa chỉ mặc định, nút tim `♡/♥` Wishlist AJAX + badge số lượng trên header. |
| **M3 — Nguyễn Tiến Đạt** | `24520285` | **FE-3: Catalog, Gian hàng Công khai, Trang Chi tiết (PDP) & Pop-up Chọn Phân Loại** | `/products`, `/stores/1`, `/stores/2`, `/products/{slug}`, thẻ `.bp-pcard` 2 nút & Pop-up `#bp-quick-buy-modal` | **Guest** + **Tự đăng ký mới** (VD: `fe-m3@beautypals.test`) | Bộ lọc `/products`, Breadcrumbs, Filter Chips xóa từng tiêu chí, tìm theo hoạt chất INCI/Alias (`Niacinamide`, `Vitamin B3`); đồng nhất thẻ sản phẩm 2 nút (`Thêm vào giỏ` + `Mua ngay`) trên `/products` & `/stores/{id}`; Pop-up chọn phân loại SKU (đổi pill cập nhật giá/tồn/mã SKU/HSD FEFO, stepper số lượng, đóng bằng `×`/nền/`Esc`); PDP 2 cột (gallery ảnh dọc, pill SKU, 2 nút `Thêm vào giỏ` AJAX + `Mua ngay`, 4 tab INCI/SKU/Mô tả/Đánh giá). |
| **M4 — Nguyễn Vũ Duy** | `24520394` | **FE-4: Giỏ hàng, Checkout, Voucher, Thanh toán Mô phỏng & Đơn hàng / Trả hàng Khách** | `/customer/cart`, `/customer/checkout`, `/customer/payments/simulator`, `/customer/payments/{id}/gateway`, `/customer/orders`, `/customer/orders/{id}`, `/customer/return-requests`, `/customer/return-requests/{id}`, `/notifications` *(khách)* | **`customer@beautypals.test`** *(độc quyền M4)* | Giỏ hàng 2 cột có ảnh thật, stepper `+ / −`, **checkbox chọn tất cả / theo shop / từng món** tự tính lại tổng tiền, nút `Tiến hành thanh toán`; Checkout hiển thị thông báo thanh toán một phần khi đi từ `Mua ngay`/checkbox, chọn 4 phương thức thanh toán (`COD`, `Cổng mô phỏng`, `VNPay`, `MoMo`) đổi nhãn nút động, áp mã Voucher AJAX (`WELCOME50`, `BEAUTY10`, `EXPIRED20`); giao diện cổng thanh toán mô phỏng (`ORD-2026-1004`); **thanh tiến trình 4 bước** trên `/customer/orders`, form đánh giá sao trên đơn `completed` (`ORD-2026-1001`), form trả hàng & danh sách thông báo. |
| **M5 — Nguyễn Hoàng Thanh Ngân** | `24521129` | **FE-5: Toàn bộ Cổng Nhà bán (Vendor Portal)** | `/vendor/register` *(tab ẩn danh)*, `/vendor/pending`, `/vendor`, `/vendor/products` (+ `create`/`edit`/`show`), `/vendor/inventory` (+ `create`/`show`), `/vendor/orders` (+ `show`), `/vendor/return-requests` (+ `show`), `/vendor/settlements` (+ `show` & CSV) | **`vendor@beautypals.test`** *(độc quyền M5)* + `vendor.pending@beautypals.test`, `vendor.rejected@example.com` | Trang đăng ký & chờ duyệt/từ chối Vendor; Dashboard Vendor (KPI 7 ngày, Top SKU, **hộp cảnh báo lô cận hạn FEFO ≤ 30 ngày**); form tạo/sửa sản phẩm (thêm/xóa dòng SKU, tra cứu INCI/Alias, upload ảnh); bảng tồn kho FEFO, form nhập lô & điều chỉnh `+ / −`; danh sách/chi tiết đơn Vendor, trả hàng Vendor, đối soát & nút xuất CSV; cuộn ngang bảng dữ liệu trên mobile `375px` & phân trang không vỡ SVG. |
| **M6 — Nguyễn Thụy Vân Trang** | `24521818` | **FE-6: Toàn bộ Cổng Quản trị (Admin Shell & 10 Phân hệ Admin)** | `/admin`, Admin Sidebar Shell + Topbar, `/admin/products`, `/admin/ingredients`, `/admin/reviews`, `/admin/vendors`, `/admin/users`, `/admin/orders`, `/admin/return-requests`, `/admin/settlements`, `/admin/audit-logs` | **`admin@beautypals.test`** *(độc quyền M6)* | Sidebar tối espresso cố định trên Desktop và trượt drawer có backdrop ở `≤ 1120px`; topbar search & badge thông báo; **kiểm tra không có thẻ `<svg>` lỗi kích thước trong Admin Shell**; thẻ KPI Dashboard, bảng Top gian hàng, kiểm duyệt sản phẩm/đánh giá/INCI/Vendor, không hiện nút tự khóa bản thân ở `/admin/users`, bộ lọc & hiển thị `old_values`/`new_values` ở `/admin/audit-logs` không tràn khung. |

> **Quy tắc chống xung đột dữ liệu khi cả 6 người chạy song song:**
> 1. **M2** và **M3** dùng **tài khoản Customer tự đăng ký mới** (không dùng chung `customer@beautypals.test` của M4 và không làm khóa `customer2@example.com`).
> 2. **M4** độc quyền `customer@beautypals.test`; khi test hủy/đặt mới hãy tạo đơn mới, **không xóa dữ liệu mẫu sẵn** trước khi chụp ảnh.
> 3. **M5** độc quyền `vendor@beautypals.test`; khi test form tạo sản phẩm/nhập lô thì thao tác trên bản nháp mới tạo, **không chuyển trạng thái đơn mẫu `VO-2026-1002-A`** trước khi M4 xem xong (hoặc tạo đơn riêng trên `vendor2@example.com`).
> 4. **M6** độc quyền `admin@beautypals.test`; khi review UI khóa tài khoản hoặc tạm khóa gian hàng, **tuyệt đối không khóa `customer@beautypals.test` hay `vendor@beautypals.test`** trong lúc M4 và M5 đang review song song (chỉ test thao tác khóa trên `customer2@example.com` và mở khóa lại ngay).

---

### 2.2. Bảng phân công chi tiết 58 kịch bản UAT Nghiệp vụ (Cross-Testing M1–M6)

Sau khi review giao diện song song, nhóm áp dụng **nguyên tắc kiểm thử chéo (Cross-Testing)** cho toàn bộ **58 kịch bản UAT chức năng** và báo kết quả về **M6 (QA Lead)** tổng hợp vào [UAT_REPORT.md](UAT_REPORT.md):

| Thành viên | MSSV | Vai trò trong đợt UAT | Nhóm kịch bản phụ trách (Kiểm thử chéo) | Danh sách mã TC | Số TC |
| :--- | :---: | :--- | :--- | :--- | :---: |
| **M1 — Nguyễn Nữ Trà Giang** *(Trưởng nhóm)* | `24520418` | Điều phối UAT, kiểm thử luồng mua hàng, voucher & thanh toán | **4.5** Giỏ hàng, Địa chỉ hậu sáp nhập, Chọn món, Mua ngay, Voucher & Hủy đơn<br>**4.6** Mô phỏng Thanh toán & Callback HMAC-SHA256 | `UAT-ORD-01`, `01B`, `02` → `07`<br>`UAT-PAY-01` → `04` | **12** |
| **M2 — Trần Nhụy Tam Tử Phục** | `24521400` | Kiểm thử Xác thực/RBAC/Quên mật khẩu & Hậu mãi | **4.1** Xác thực, Tài khoản, Quên mật khẩu & Phân quyền RBAC<br>**4.8** Trả hàng, Hoàn nhập Kho & Hoàn tiền | `UAT-AUTH-01` → `06`<br>`UAT-RET-01` → `05` | **11** |
| **M3 — Nguyễn Tiến Đạt** | `24520285` | Kiểm thử kiểm duyệt Gian hàng & Vận hành đơn | **4.2** Đăng ký & Kiểm duyệt Gian hàng Vendor<br>**4.7** Vòng đời Xử lý Đơn hàng Vendor, Email & `orders:complete` | `UAT-VND-01` → `05`<br>`UAT-FUL-01` → `05` | **10** |
| **M4 — Nguyễn Vũ Duy** | `24520394` | Kiểm thử Catalog/INCI/Pop-up & Tồn kho theo lô | **4.3** Thành phần INCI, Sản phẩm, Catalog, Storefront & Pop-up phân loại<br>**4.4** Tồn kho theo Lô, Nhập lô, Cảnh báo cận hạn & Hết hạn | `UAT-CAT-01` → `07`<br>`UAT-INV-01` → `05` | **12** |
| **M5 — Nguyễn Hoàng Thanh Ngân** | `24521129` | Kiểm thử Thông báo, Đánh giá/Wishlist/SEO & Bảo mật UI | **4.9** Thông báo Trong Ứng dụng<br>**4.11** Yêu thích (Wishlist), Đánh giá, Tiện ích vận hành & SEO<br>**4.12** Responsive (`375/768/1280px`) & Bảo mật UI *(tổng hợp 6 gói FE)* | `UAT-NTF-01` → `02`<br>`UAT-ENG-01` → `03`<br>`UAT-UX-01` → `03` | **8** |
| **M6 — Nguyễn Thụy Vân Trang** *(QA Lead)* | `24521818` | Tổng hợp QA, kiểm thử Admin/Đối soát CSV/Audit & Re-test | **4.10** Giám sát Admin, Đối soát Tài chính (CSV) & Audit Log<br>+ Tổng hợp kết quả 58 TC, quản lý Defect Log & chạy lại hồi quy | `UAT-ADM-01` → `05` | **5** *(+ tổng hợp 58 TC)* |
| **Tổng cộng** | | | **12 nhóm chức năng** | **58 kịch bản UAT** | **58** |

### 2.3. Quy trình phối hợp thực hiện
1. **Bước 1 — Dựng môi trường sạch (M1 điều phối):** Chạy `migrate:fresh --seed` trên Docker để cả nhóm dùng chung một mốc dữ liệu chuẩn.
2. **Bước 2 — Review Frontend Song Song (M1–M6 chạy đồng thời theo Mục 2.1):** Cả 6 thành viên mở trình duyệt thực hiện gói FE-1 → FE-6 của mình ngay lập tức, không ai phải chờ ai, ghi chú lỗi hiển thị/responsive nếu có.
3. **Bước 3 — Kiểm thử UAT Nghiệp vụ (M1–M6 theo Mục 2.2):** Chạy các luồng ghi/đổi trạng thái dữ liệu (`4.1` → `4.12`), lưu ảnh chụp màn hình bằng chứng.
4. **Bước 4 — Ghi nhận lỗi, sửa & Ký duyệt (M6 + M1):** Khi gặp ca `FAIL`, ghi mã lỗi vào mục **6.2 (Defect Log)**; sau khi sửa chạy lại `php artisan test` + `pint --test`, cập nhật [UAT_REPORT.md](UAT_REPORT.md) và ký xác nhận.

---

## 3. Chuẩn bị Môi trường & Dữ liệu Mẫu

### 3.1. Khởi động hệ thống & làm mới dữ liệu kiểm thử
Chạy tại thư mục gốc dự án (`MainProject`):

```powershell
# 1. Bật Docker (nếu chưa chạy) — hoặc chạy setup.bat lần đầu
docker compose up -d

# 2. Dựng sạch CSDL và nạp lại toàn bộ dữ liệu demo (chỉ dùng khi bắt đầu đợt UAT mới)
docker compose exec app php artisan migrate:fresh --seed

# 3. Kiểm tra lược đồ Catalog và lịch chạy nền
docker compose exec app php artisan catalog:check-schema
docker compose exec app php artisan schedule:list
```

Mở trình duyệt tại: `http://localhost:8081` *(nhấn `Ctrl + F5` sau mỗi lần cập nhật CSS/JS)*.

### 3.2. Tài khoản demo có sẵn sau khi seed (`Password123!`)

| Vai trò / Trạng thái | Email | Mật khẩu | Ghi chú |
| --- | --- | --- | --- |
| **Admin** | `admin@beautypals.test` | `Password123!` | Toàn quyền quản trị (`/admin`) |
| **Customer 1 (Active)** | `customer@beautypals.test` | `Password123!` | Có sẵn 2 địa chỉ giao hàng, đơn mẫu `ORD-2026-1001`, `1002`, `1004` |
| **Customer 2 (Active)** | `customer2@example.com` | `Password123!` | Dùng kiểm tra cách ly dữ liệu giữa các khách hàng (`ORD-2026-1003`) |
| **Customer bị khóa** | `locked@beautypals.test` | `Password123!` | Trạng thái `locked`, kiểm tra chặn đăng nhập |
| **Vendor 1 (Approved)** | `vendor@beautypals.test` | `Password123!` | Gian hàng *BeautyPals Official Store* (có 2 lô `LOT-2026-001`, `LOT-2026-002` cho `INN-GTC-50ML`) |
| **Vendor 2 (Approved)** | `vendor2@example.com` | `Password123!` | Gian hàng *An Minh Cosmetics Store* (dùng kiểm tra đa nhà bán & cách ly Vendor) |
| **Vendor chờ duyệt** | `vendor.pending@beautypals.test` | `Password123!` | Gian hàng *Pending Glow Shop* (`/vendor/pending`) |
| **Vendor bị từ chối** | `vendor.rejected@example.com` | `Password123!` | Gian hàng *Fake Brand Store* (dùng kiểm tra gửi lại hồ sơ) |

### 3.3. Dữ liệu nghiệp vụ mẫu có sẵn
- **Đơn hàng mẫu:**
  - `ORD-2026-1001` (`VO-2026-1001-A`): đơn đã `completed` của Vendor 1 — Gross `730.000 ₫`, Hoa hồng `73.000 ₫` (10%), Net `657.000 ₫` (dùng đối chiếu kỳ đối soát & gửi đánh giá sản phẩm sau mua).
  - `ORD-2026-1002`: đơn đa nhà bán (`VO-2026-1002-A` đang `shipped`, `VO-2026-1002-B` đang `confirmed`, đơn cha `processing`).
  - `ORD-2026-1003` (`VO-2026-1003-A`): đơn `pending` COD của Customer 2 tại Vendor 2.
  - `ORD-2026-1004` (`VO-2026-1004-A`): đơn `pending` VNPay của Customer 1 kèm giao dịch `VNPAY-2026-1004` (`450.000 ₫`, trạng thái `pending`) dùng thử mô phỏng thanh toán.
- **Mã giảm giá (Voucher) mẫu từ `PromotionSeeder`:**
  - `WELCOME50`: giảm cố định `50.000 ₫` cho đơn tối thiểu `200.000 ₫` (`active`).
  - `BEAUTY10`: giảm `10%` tối đa `100.000 ₫` cho đơn tối thiểu `300.000 ₫` (`active`).
  - `FREESHIP` (`30.000 ₫`, tối thiểu `150.000 ₫`) & `FREESHIP30K` (`30.000 ₫`, tối thiểu `100.000 ₫`, `active`).
  - `EXPIRED20`: giảm `20.000 ₫` đã hết hạn (`expired`) — dùng test từ chối voucher hết hạn.
- **Lô hàng mẫu FEFO (`INN-GTC-50ML` — Vendor 1):**
  - `LOT-2026-001`: HSD +6 tháng, `qty_on_hand = 45`, `qty_reserved = 5`, khả dụng `40`.
  - `LOT-2026-002`: HSD +24 tháng, `qty_on_hand = 100`, `qty_reserved = 0`, khả dụng `100`.
- **Tỷ lệ hoa hồng mặc định:** `10.00%` (riêng `cham-soc-da-mat`: `12.00%`, `trang-diem`: `15.00%`, `cham-soc-co-the`: `10.00%`).
- **Luồng mua hàng trực tiếp trên web:** Từ `/`, `/products` hoặc `/stores/{id}`, bấm **`Thêm vào giỏ`** (AJAX nếu 1 SKU, hoặc mở pop-up chọn phân loại nếu đa SKU) hoặc bấm **`Mua ngay`** → chọn phân loại/số lượng trong pop-up (hoặc trên `/products/{slug}`) → chuyển thẳng sang `/customer/checkout?sku_ids[]=...` (không gộp món cũ trong giỏ) → chọn địa chỉ mới hậu sáp nhập, áp voucher và đặt COD hoặc thanh toán trực tuyến mô phỏng.

---

## 4. Kịch Bản Kiểm Thử UAT Chi Tiết (58 Kịch Bản)

> **Quy ước cột Kết quả:** Điền `PASS`, `FAIL`, `BLOCKED` hoặc `N/A` kèm ngày thực hiện khi kiểm thử thủ công trên trình duyệt.

### 4.1. Xác thực, Tài khoản, Quên mật khẩu & Phân quyền (RBAC) — *Phụ trách: M2 (Trần Nhụy Tam Tử Phục)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-AUTH-01** | P0 | M2 | Guest | `/register` | 1. Mở `/register`.<br>2. Nhập họ tên, email mới chưa tồn tại, mật khẩu hợp lệ + xác nhận mật khẩu.<br>3. Bấm Đăng ký. | Tài khoản mới được tạo với vai trò `customer`, trạng thái `active`, chuyển vào `/customer`. Thử đăng ký lại cùng email hoặc lệch mật khẩu xác nhận → báo lỗi validation rõ ràng. | [ ] | |
| **UAT-AUTH-02** | P0 | M2 | Guest | `/login` | 1. Đăng nhập lần lượt bằng `admin@beautypals.test`, `vendor@beautypals.test`, `customer@beautypals.test`.<br>2. Thử nút hiện/ẩn mật khẩu.<br>3. Bấm Đăng xuất. | Mỗi vai trò điều hướng đúng về `/admin`, `/vendor`, `/customer` với giao diện shell/menu tương ứng; nút hiện/ẩn mật khẩu hoạt động; đăng xuất xong không quay lại được trang bảo vệ. | [ ] | |
| **UAT-AUTH-03** | P0 | M2 | Guest | `/login` | 1. Nhập đúng email `customer2@example.com` và nhập sai mật khẩu **5 lần liên tiếp**.<br>2. Tải lại trang `/login`.<br>3. Thử đăng nhập bằng tài khoản `admin@beautypals.test` đúng mật khẩu trên cùng máy. | Sau lần sai thứ 5, email `customer2@example.com` bị chặn tạm 15 phút và hiện đồng hồ đếm ngược (chỉ 1 khung lỗi, tải lại trang vẫn giữ đúng thời gian server). Tài khoản `admin@beautypals.test` vẫn đăng nhập bình thường. | [ ] | |
| **UAT-AUTH-04** | P0 | M2 | Guest / Admin | `/login` & `/admin/users` | 1. Đăng nhập bằng `locked@beautypals.test` (mật khẩu đúng).<br>2. Ở trình duyệt khác: đăng nhập `customer2@example.com`, sau đó dùng Admin khóa tài khoản này rồi F5 trang của Customer 2. | `locked@beautypals.test` bị từ chối đăng nhập. Phiên đang mở của `customer2@example.com` tự động bị đăng xuất ngay ở request kế tiếp. *(Mở khóa lại sau khi test).* | [ ] | |
| **UAT-AUTH-05** | P0 | M2 | Guest / Customer / Vendor / Admin | `/admin`, `/vendor`, `/customer` | 1. Guest truy cập `/admin`, `/vendor`, `/customer/cart`.<br>2. Customer truy cập `/admin`, `/vendor`.<br>3. Vendor truy cập `/admin`, `/customer/cart`.<br>4. Admin truy cập `/vendor`, `/customer/orders`. | Guest bị chuyển về `/login`. Mọi truy cập trái vai trò đều trả về trang **HTTP 403** thân thiện, không lộ dữ liệu nghiệp vụ. | [ ] | |
| **UAT-AUTH-06** | P1 | M2 | Guest / Customer | `/forgot-password`, `/reset-password/{token}`, `/customer` | 1. Từ `/login` bấm **Quên mật khẩu**, nhập email tài khoản mới tạo ở `UAT-AUTH-01` → kiểm tra link đặt lại trong mail log (`storage/logs/laravel.log`) → đặt mật khẩu mới và đăng nhập lại.<br>2. Tại `/customer`, thử cập nhật Họ tên / SĐT (`PUT /customer/profile`) và đổi mật khẩu (`PUT /customer/profile/password`). | Gửi link reset thành công (có giới hạn tần suất `throttle:6,1`), đặt lại mật khẩu mới đăng nhập được ngay; cập nhật hồ sơ & đổi mật khẩu tại `/customer` kiểm tra đúng mật khẩu hiện tại trước khi lưu. | [ ] | |

---

### 4.2. Đăng ký & Kiểm duyệt Gian hàng Vendor — *Phụ trách: M3 (Nguyễn Tiến Đạt)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-VND-01** | P0 | M3 | Guest | `/vendor/register` | 1. Từ header topbar/footer bấm **Mở gian hàng** (`/vendor/register`).<br>2. Thử tải tệp sai định dạng (`.txt`/`.exe`) hoặc lớn hơn 5 MB.<br>3. Nhập đầy đủ thông tin cửa hàng mới + MST mới + tải tệp PDF/JPG hợp lệ (≤ 5 MB) và gửi. | Chặn tệp sai định dạng / quá 5 MB. Khi gửi hợp lệ: tạo tài khoản Vendor + gian hàng trạng thái `pending`, chuyển về `/vendor/pending`. File giấy phép không thể mở trực tiếp qua URL public. | [ ] | |
| **UAT-VND-02** | P0 | M3 | Vendor (Pending) | `/vendor/pending`, `/vendor/products` | 1. Đăng nhập `vendor.pending@beautypals.test`.<br>2. Thử gõ trực tiếp `/vendor`, `/vendor/products`, `/vendor/orders`. | Chỉ xem được trang trạng thái chờ duyệt `/vendor/pending`; mọi đường dẫn quản lý cửa hàng đều bị chặn/chuyển hướng về `/vendor/pending`. | [ ] | |
| **UAT-VND-03** | P0 | M3 | Admin / Customer | `/admin/vendors`, `/admin/vendors/{id}/license` | 1. Đăng nhập Admin → `/admin/vendors`, lọc trạng thái `pending`.<br>2. Mở chi tiết gian hàng vừa đăng ký và tải file giấy phép.<br>3. Sao chép URL tải giấy phép, đăng nhập bằng Customer rồi mở URL đó. | Admin tải được file giấy phép thành công (`200`). Customer hoặc Vendor khác mở cùng URL bị từ chối (`403`). | [ ] | |
| **UAT-VND-04** | P0 | M3 | Admin / Vendor | `/admin/vendors/{id}`, `/vendor/pending` | 1. Admin bấm **Từ chối** khi bỏ trống lý do.<br>2. Nhập lý do cụ thể rồi bấm **Từ chối**.<br>3. Đăng nhập tài khoản Vendor bị từ chối (hoặc `vendor.rejected@example.com`), xem lý do và nộp lại hồ sơ (`POST /vendor/resubmit`). | Bỏ trống lý do bị chặn validation. Khi có lý do: trạng thái chuyển `rejected`, lưu lý do và ghi `audit_logs` với đúng `old_values` trước cập nhật. Vendor thấy rõ lý do từ chối và gửi lại hồ sơ chuyển về `pending`. | [ ] | |
| **UAT-VND-05** | P0 | M3 | Admin / Vendor | `/admin/vendors/{id}` | 1. Admin bấm **Duyệt** gian hàng ở bước trên → đăng nhập lại Vendor đó.<br>2. Admin chuyển trạng thái gian hàng sang **Tạm khóa (Suspended)** kèm lý do → thử truy cập `/vendor`, `/stores/{id}` và tìm sản phẩm của shop trên `/products` & `/api/catalog/products`.<br>3. Admin khôi phục trạng thái duyệt. | Sau duyệt: Vendor vào được `/vendor` và `/stores/{id}` hiển thị công khai. Sau tạm khóa: Vendor bị chặn quản lý, `/stores/{id}` trả `404`, sản phẩm ẩn khỏi catalog và không thêm giỏ được; mọi thao tác đều có bản ghi trong `/admin/audit-logs`. | [ ] | |

---

### 4.3. Thành phần INCI, Quản lý Sản phẩm, Catalog, Gian hàng & Pop-up Phân loại — *Phụ trách: M4 (Nguyễn Vũ Duy)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-CAT-01** | P1 | M4 | Admin | `/admin/ingredients` | 1. Mở `/admin/ingredients`, tạo thành phần mới kèm alias.<br>2. Thử tạo lại đúng tên/alias đã tồn tại.<br>3. Sửa thành phần vừa tạo rồi xóa nó.<br>4. Thử xóa một thành phần đang gắn vào sản phẩm (VD: `Niacinamide`). | Tạo/sửa/xóa thành phần chưa dùng thành công. Trùng tên/alias bị chặn và giữ lại dữ liệu cũ. Thành phần đang gắn sản phẩm **không được phép xóa**. | [ ] | |
| **UAT-CAT-02** | P0 | M4 | Vendor | `/vendor/products/create` | 1. Đăng nhập `vendor@beautypals.test` → `/vendor/products/create`.<br>2. Nhập tên, danh mục, thương hiệu, mô tả, thêm 1–2 SKU (giá nguyên VNĐ), tải ảnh hợp lệ (JPEG/PNG/WebP ≤ 5 MB).<br>3. Ô tìm thành phần gõ alias `Vitamin B3` (gọi `/ingredients/lookup`) và chọn `Niacinamide`.<br>4. Lưu nháp, sau đó bấm **Gửi duyệt**. | Tra cứu nhận diện được cả tên INCI lẫn alias không trùng lặp. Sản phẩm lưu thành công ở trạng thái `draft`, sau khi bấm Gửi duyệt chuyển `pending`. | [ ] | |
| **UAT-CAT-03** | P0 | M4 | Vendor | `/vendor/products` | 1. Thử xóa một sản phẩm/SKU đã từng xuất hiện trong đơn hàng (VD: `INN-GTC-50ML`).<br>2. Sao chép URL sửa sản phẩm của Vendor 1, đăng nhập `vendor2@example.com` rồi mở URL đó. | Hệ thống chặn xóa SKU/sản phẩm đã phát sinh đơn hàng. Vendor 2 truy cập sản phẩm của Vendor 1 nhận `403`. | [ ] | |
| **UAT-CAT-04** | P0 | M4 | Admin | `/admin/products` | 1. Đăng nhập Admin → `/admin/products`, lọc `pending`.<br>2. Mở sản phẩm vừa gửi ở `UAT-CAT-02`: thử Từ chối không lý do → từ chối có lý do → Vendor gửi duyệt lại → Admin bấm **Duyệt**.<br>3. Thử **Ẩn** (`hide`) sản phẩm đã duyệt kèm lý do, rồi **Khôi phục** (`restore`). | Trạng thái chuyển đúng luồng (`pending` → `rejected` → `pending` → `approved` → `hidden` → `approved`); từ chối/ẩn bắt buộc lý do; gửi thông báo cho chủ shop và lưu lịch sử kiểm duyệt đầy đủ. | [ ] | |
| **UAT-CAT-05** | P0 | M4 | Guest | `/products`, `/products/{slug}` & `GET /api/catalog/products` | 1. Mở `/products` (chưa đăng nhập), lọc theo từ khóa, danh mục, thương hiệu, khoảng giá, `Chỉ sản phẩm còn hàng`, sắp xếp.<br>2. Bấm vào chi tiết sản phẩm `/products/{slug}` xem gallery ảnh, pill SKU, tồn khả dụng, HSD gần nhất và 4 tab (INCI, Phiên bản/Tồn kho, Mô tả, Đánh giá).<br>3. Thử gọi API `/api/catalog/products?q=%25&in_stock=1` và tham số sai `?sort=invalid`. | Trang web và API chỉ hiển thị sản phẩm `approved` của Vendor `approved` có SKU active; mở slug sản phẩm `draft`/`pending`/Vendor chưa duyệt trả **404**; ký tự `%`/`_` được xử lý literal; API nhận tham số sai trả **422**. | [ ] | |
| **UAT-CAT-06** | P0 | M4 | Guest | Header Search, `/search/suggest`, `/products`, `/stores/{vendor}` | 1. Gõ `Niac` hoặc `Vitamin B3` vào thanh tìm kiếm trên header → kiểm tra hộp gợi ý tự động (Sản phẩm, Thương hiệu, Hoạt chất INCI).<br>2. Bấm vào gợi ý hoạt chất hoặc tìm `/products?q=Vitamin+B3` & `/products?q=Niacinamide`.<br>3. Trên `/products` đang lọc nhiều điều kiện, bấm dấu `×` trên từng Filter Chip hoặc **Xóa tất cả**.<br>4. Bấm tên gian hàng trên thẻ sản phẩm hoặc trang chủ để mở `/stores/1` & thử tìm/lọc bên trong gian hàng. | Gợi ý tự động chỉ trả sản phẩm `approved`, hỗ trợ khớp cả alias INCI; trang `/products` và API tìm ra đúng sản phẩm chứa hoạt chất INCI/alias dù tên sản phẩm không nhắc tới; Filter Chips gỡ đúng từng điều kiện lọc; `/stores/{vendor}` hiển thị thông tin gian hàng, điểm sao trung bình và danh sách sản phẩm thuộc đúng shop. | [ ] | |
| **UAT-CAT-07** | P0 | M4 | Guest / Customer | `/`, `/products`, `/stores/{vendor}`, `/products/{slug}` | 1. Kiểm tra thẻ sản phẩm trên cả **3 trang**: Trang chủ (`/`), Danh mục (`/products`), Gian hàng (`/stores/1`).<br>2. Với sản phẩm còn hàng: bấm **`Mua ngay`** (hoặc **`Thêm vào giỏ`** ở sản phẩm nhiều phân loại) → kiểm tra pop-up `#bp-quick-buy-modal`.<br>3. Đổi giữa các nút phân loại (SKU), chỉnh stepper số lượng, thử đóng bằng `×` / click nền / phím `Esc`.<br>4. Mở `/products/{slug}` (đăng nhập Customer), kiểm tra cả 2 nút **`Thêm vào giỏ`** & **`Mua ngay`**. | Cả 3 trang đồng bộ thẻ 1:1 với 2 nút `Thêm vào giỏ` + `Mua ngay` (sản phẩm hết hàng hiện `Tạm hết hàng`). Pop-up cập nhật tức thì giá, tồn kho, mã SKU, HSD FEFO theo phân loại chọn; khách vãng lai thấy nút `Xem chi tiết` + `Đăng nhập để mua ngay`, khách đã đăng nhập có đủ `Thêm vào giỏ hàng` (AJAX) & `Mua ngay`. Trang PDP hiển thị đủ 2 nút và tự khóa khi chọn SKU hết hàng. | [ ] | |

---

### 4.4. Tồn kho theo Lô, Nhập lô, Cảnh báo Cận hạn & Hết hạn Tự động — *Phụ trách: M4 (Nguyễn Vũ Duy)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-INV-01** | P0 | M4 | Vendor | `/vendor/inventory` & `/vendor` | 1. Đăng nhập `vendor@beautypals.test` → **Tồn kho**.<br>2. Kiểm tra thứ tự hiển thị và số liệu lô `LOT-2026-001` vs `LOT-2026-002` của `INN-GTC-50ML`.<br>3. Mở `/vendor` kiểm tra khối cảnh báo lô hàng sắp hết hạn FEFO (≤ 30 ngày) nếu có lô cận hạn. | Danh sách sắp xếp theo HSD gần nhất lên trên (`LOT-2026-001` trước `LOT-2026-002`); cột `Có thể bán = Thực tế - Giữ chỗ` chính xác (`45 - 5 = 40`). Lô `active` có HSD trong vòng 30 ngày tới hiển thị cảnh báo đỏ/vàng nổi bật trên Dashboard Vendor kèm số ngày còn lại. | [ ] | |
| **UAT-INV-02** | P0 | M4 | Vendor | `/vendor/inventory/{batch}` | 1. Mở **Xem / Điều chỉnh** của `LOT-2026-001`.<br>2. Nhập `+5`, lý do `Kiểm kê thừa 5 hộp` → Lưu.<br>3. Nhập `-3`, lý do `Hỏng vỏ hộp` → Lưu.<br>4. Thử các ca không hợp lệ: bỏ trống lý do, nhập `0`, nhập `1.5`, nhập số âm lớn hơn `(Thực tế - Giữ chỗ)`. | `+5` và `-3` cập nhật đúng `qty_on_hand`, giữ nguyên `qty_reserved` và ghi lịch sử `stock_movements` có delta, lý do, người thao tác, thời gian. Mọi ca sai (đặc biệt trừ xuống nhỏ hơn giữ chỗ) đều bị chặn không đổi DB. | [ ] | |
| **UAT-INV-03** | P1 | M4 | Vendor 2 | `/vendor/inventory/{batch}` | Đăng nhập `vendor2@example.com`, mở trực tiếp URL lô `LOT-2026-001` thuộc Vendor 1. | Trả về HTTP **403**, không xem và không điều chỉnh được lô của cửa hàng khác. | [ ] | |
| **UAT-INV-04** | P0 | M4 | Ops / System | CLI (`batches:expire`) | 1. Chạy `docker compose exec app php artisan batches:expire`.<br>2. (Tùy chọn test dữ liệu biên): tạo hoặc cập nhật 1 lô `active` có `exp_date = hôm nay` (theo `Asia/Ho_Chi_Minh`), chạy lại lệnh.<br>3. Chạy lệnh thêm lần nữa. | Lô `active` có HSD ≤ hôm nay chuyển `expired`, giữ nguyên số liệu lịch sử tồn, không đóng góp vào số lượng `Có thể bán` (`0`), bị loại khỏi `in_stock=1` và không thể thêm vào giỏ. Chạy lần 2 báo 0 lô mới (idempotent). | [ ] | |
| **UAT-INV-05** | P0 | M4 | Vendor | `/vendor/inventory/create` | 1. Từ `/vendor/inventory`, bấm **+ Nhập lô mới**.<br>2. Chọn 1 SKU của cửa hàng, nhập mã lô mới, ngày SX, HSD > hôm nay, số lượng nhập (VD: `50`), ghi chú và bấm **Lưu lô hàng mới**.<br>3. Thử nhập trùng mã lô vừa tạo hoặc chọn HSD ≤ hôm nay. | Tạo thành công lô mới (`qty_on_hand = qty_received`, `qty_reserved = 0`, `status = active`) kèm lịch sử `inbound_purchase`. Trùng mã lô hoặc HSD không hợp lệ bị chặn; không cho phép nhập kho cho SKU cửa hàng khác (`403`). | [ ] | |

---

### 4.5. Giỏ hàng Đa nhà bán, Địa chỉ Hậu Sáp Nhập, Chọn món, Mua ngay, Voucher, FEFO & Hủy đơn — *Phụ trách: M1 (Nguyễn Nữ Trà Giang)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-ORD-01** | P0 | M1 | Customer | `/products`, `/products/{slug}` & `/customer/cart` | 1. Đăng nhập `customer@beautypals.test`.<br>2. Từ thẻ sản phẩm hoặc PDP, thêm ít nhất 2 sản phẩm thuộc **2 Vendor khác nhau** bằng AJAX (quan sát toast thông báo + badge giỏ hàng trên header không tải lại trang).<br>3. Mở `/customer/cart`, kiểm tra ảnh sản phẩm, nút stepper `+ / −`, cập nhật số lượng, thử nhập vượt tồn khả dụng, thử xóa 1 dòng rồi thêm lại. | Thêm giỏ hàng mượt bằng AJAX kèm toast và badge khớp tổng số lượng. Giỏ hiển thị gom nhóm rõ theo từng gian hàng, tính đúng tạm tính từng gian hàng và tổng giỏ hàng. Cập nhật vượt tồn khả dụng bị từ chối và giữ nguyên số lượng cũ. | [ ] | |
| **UAT-ORD-01B** | P0 | M1 | Customer | `/customer/addresses` & `/customer/checkout` | 1. Đăng nhập tài khoản Customer mới tạo ở `UAT-AUTH-01` (chưa có địa chỉ) → thêm sản phẩm → vào `/customer/checkout`.<br>2. Kiểm tra chú thích **Địa chỉ mới** (không còn ô bắt buộc Quận/Huyện) và điền Số nhà/đường, Phường/Xã, Tỉnh/TP + ô tùy chọn **Địa chỉ trước khi sáp nhập** → bấm **Lưu địa chỉ & Tiếp tục đặt hàng**.<br>3. Vào `/customer/addresses` thêm địa chỉ thứ 2 (bỏ trống địa chỉ trước sáp nhập), đổi mặc định, sửa và xóa 1 địa chỉ. | Địa chỉ mới hậu sáp nhập lưu thành công không cần `district`; trường `pre_merger_address` hiển thị rõ ở Sổ địa chỉ, Checkout và được chụp vào `orders.address_text` khi đặt đơn. Đổi mặc định an toàn, xóa mặc định tự nâng địa chỉ còn lại; Customer khác truy cập nhận **403**. | [ ] | |
| **UAT-ORD-02** | P0 | M1 | Customer | `/customer/checkout` | 1. Từ giỏ hàng đa nhà bán ở `UAT-ORD-01`, bấm **Tiến hành thanh toán**.<br>2. Kiểm tra địa chỉ mặc định, chọn phương thức **COD**.<br>3. Bấm **Đặt hàng COD** (thử bấm nhanh 2 lần liên tiếp). | Nút chuyển sang *Đang xử lý đơn hàng...* và tự khóa chống bấm đúp; hệ thống tạo đúng **1 đơn cha** tách thành **2 đơn con** tương ứng 2 Vendor, giỏ hàng được làm trống, chụp `commission_rate` và `commission_amount` tại thời điểm đặt. | [ ] | |
| **UAT-ORD-03** | P0 | M1 | Customer / Vendor | `/vendor/inventory` & `/vendor/orders/{id}` | 1. Đặt đơn mới cho SKU `INN-GTC-50ML` với số lượng lớn hơn phần khả dụng của `LOT-2026-001` (VD: đặt `45` khi `LOT-2026-001` còn khả dụng `40` và `LOT-2026-002` còn `100`).<br>2. Mở chi tiết đơn phía Vendor 1 (`/vendor/orders/{id}`) và trang **Tồn kho**. | Phân bổ FEFO giữ chỗ (`held`) hết phần khả dụng của **lô gần hạn (`LOT-2026-001`) trước**, phần còn lại mới lấy từ **lô xa hạn (`LOT-2026-002`)**; `qty_reserved` tăng tương ứng, `qty_on_hand` chưa bị trừ. | [ ] | |
| **UAT-ORD-04** | P0 | M1 | Customer | `/customer/orders/{order}` | 1. Mở chi tiết đơn COD vừa đặt ở `UAT-ORD-02` (tất cả đơn con đang `pending`).<br>2. Nhập lý do hủy và bấm **Hủy đơn hàng**.<br>3. Kiểm tra lại trang Tồn kho của các Vendor liên quan.<br>4. Mở đơn `ORD-2026-1002` (đã `confirmed`/`shipped`) và 1 đơn thanh toán online đã `paid`. | Đơn COD `pending` hủy thành công, tất cả đơn con chuyển `cancelled`, toàn bộ tồn giữ chỗ (`qty_reserved`) được nhả về ban đầu (`released`). Đơn đã xử lý hoặc đơn online đã thanh toán `paid` **không cho phép tự hủy**. | [ ] | |
| **UAT-ORD-05** | P0 | M1 | Concurrency (CLI) | `tests/Load/S5CheckoutConcurrency.php` | Chạy kiểm thử đồng thời trên Docker khi tồn khả dụng = 1:<br>`docker compose exec app php tests/Load/S5CheckoutConcurrency.php` | Đúng **1 request** đặt hàng thành công, các request tranh chấp còn lại bị từ chối sạch do hết tồn; không âm kho, không oversell. | [ ] | |
| **UAT-ORD-06** | P0 | M1 | Customer | `/`, `/products/{slug}`, `/customer/cart`, `/customer/checkout` | 1. Đảm bảo trong giỏ đang có sẵn 1 sản phẩm A.<br>2. Ra trang chủ (hoặc PDP) bấm **`Mua ngay`** sản phẩm B (chọn phân loại trong pop-up nếu từ trang chủ) → chuyển tới `/customer/checkout?sku_ids[]=...` → đặt đơn.<br>3. Quay lại `/customer/cart`, thêm thêm sản phẩm C rồi **bỏ tick** sản phẩm A, chỉ tick sản phẩm C và bấm **Thanh toán sản phẩm đã chọn** → đặt đơn. | Checkout chỉ hiển thị & tính tiền đúng sản phẩm đã chọn (kèm thông báo số sản phẩm còn giữ nguyên trong giỏ); sau khi đặt đơn B (hoặc C), sản phẩm A **vẫn còn nguyên trong giỏ hàng** không bị gộp nhầm hay xóa mất. | [ ] | |
| **UAT-ORD-07** | P0 | M1 | Customer / Vendor | `/customer/checkout`, `/customer/orders/{order}`, `/vendor/orders/{id}` | 1. Ở trang Checkout có tổng tiền ≥ `300.000 ₫`, thử nhập `EXPIRED20` → bấm **Áp dụng**.<br>2. Bấm chip **`BEAUTY10`** (hoặc `WELCOME50`) → kiểm tra số tiền giảm & tổng thanh toán cập nhật AJAX → bấm đặt hàng.<br>3. Kiểm tra đơn con (do sàn tài trợ nên `vendor_orders.discount = 0`, `subtotal` giữ nguyên).<br>4. Thử hủy đơn (hoặc để Vendor từ chối toàn bộ đơn con) → thử áp lại đúng mã voucher đó ở đơn mới. | `EXPIRED20` bị từ chối với thông báo rõ ràng. Mã hợp lệ giảm đúng số tiền (tính trên đúng SKU đã chọn), tăng `used_count` và chặn dùng trùng khi còn hiệu lực. Khi khách hủy **hoặc** tất cả Vendor từ chối đơn (đơn cha thành `cancelled`), lượt voucher được tự động hoàn lại và khách dùng lại được ngay *(nếu đơn đa shop chỉ 1 shop từ chối, voucher vẫn giữ nguyên)*. | [ ] | |

---

### 4.6. Mô phỏng Cổng Thanh toán & Callback HMAC-SHA256 — *Phụ trách: M1 (Nguyễn Nữ Trà Giang)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-PAY-01** | P1 | M1 | Customer | `/customer/payments/simulator` | 1. Đăng nhập `customer@beautypals.test` → vào **Thanh toán trực tuyến (Mô phỏng)**.<br>2. Mở cổng của đơn `ORD-2026-1004` (`VNPAY-2026-1004`).<br>3. Bấm **Thử Chữ ký sai (403)**. | Callback bị từ chối (chữ ký HMAC-SHA256 không hợp lệ); trạng thái Payment và Order vẫn giữ `PENDING`. | [ ] | |
| **UAT-PAY-02** | P1 | M1 | Customer | `/customer/payments/{id}/gateway` | 1. Trên cùng giao dịch, bấm **Giả lập Thất bại (FAILED)**.<br>2. Bấm **Khởi tạo giao dịch mới** để tạo `txn_ref` mới. | Payment cũ chuyển `FAILED`, đơn vẫn cho phép khởi tạo phiên mới với mã `txn_ref` khác ở trạng thái `PENDING`. | [ ] | |
| **UAT-PAY-03** | P0 | M1 | Customer | `/customer/payments/{id}/gateway` | 1. Trên giao dịch `PENDING` mới, bấm **Giả lập Thành công (PAID)**.<br>2. Ghi nhận `paid_at`, sau đó bấm **Giả lập Thành công (PAID)** lần thứ 2 liên tiếp. | Lần 1: Payment và `orders.payment_status` cùng chuyển `PAID`, lưu `paid_at`. Lần 2: xử lý **idempotent theo `txn_ref`**, không sinh lỗi và không thay đổi `paid_at`. | [ ] | |
| **UAT-PAY-04** | P0 | M1 | Customer | `/customer/checkout` → `/customer/payments/{id}/gateway` | 1. Vào `/customer/checkout`, chọn radio **VNPay (Mô phỏng)** hoặc **Ví MoMo (Mô phỏng)** / **Cổng mô phỏng**.<br>2. Kiểm tra nhãn nút submit tự đổi thành **Đặt hàng & Thanh toán trực tuyến**.<br>3. Bấm đặt hàng và xác nhận thanh toán thành công trên cổng mô phỏng. | Tạo đơn hàng kèm phương thức thanh toán tương ứng, tự khởi tạo phiên giao dịch `Payment` và chuyển thẳng sang trang cổng thanh toán mô phỏng; xác nhận `PAID` đồng bộ `orders.payment_status = paid`. | [ ] | |

---

### 4.7. Vòng đời Xử lý Đơn hàng phía Vendor, Email & Tự động Hoàn tất — *Phụ trách: M3 (Nguyễn Tiến Đạt)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-FUL-01** | P0 | M3 | Vendor | `/vendor/orders` | 1. Đăng nhập `vendor@beautypals.test` → **Đơn hàng**.<br>2. Lọc theo trạng thái `pending` và thử chuyển trang (nếu có nhiều trang).<br>3. Thử mở URL đơn `VO-2026-1003-A` (thuộc Vendor 2). | Chỉ hiển thị đơn của Vendor 1, bộ lọc giữ nguyên khi phân trang. Mở đơn thuộc Vendor 2 trả về **HTTP 403**. | [ ] | |
| **UAT-FUL-02** | P0 | M3 | Vendor | `/vendor/orders/{id}` & `laravel.log` | 1. Mở 1 đơn `pending` mới đặt ở Nhóm 4.5.<br>2. Ghi lại `qty_on_hand` và `qty_reserved` của các lô phân bổ.<br>3. Chuyển tuần tự: **Xác nhận** (`confirmed`) → **Đóng gói** (`packed`) → **Giao hàng** (`shipped`) → **Đã giao** (`delivered`). | Chỉ hiển thị nút trạng thái kế tiếp hợp lệ; timeline ghi đủ người xử lý và thời gian; gửi thông báo in-app và xếp hàng gửi email `OrderStatusChangedMail` sau commit. Ngay khi chuyển sang `shipped`: phân bổ chuyển `committed`, **`qty_on_hand` và `qty_reserved` giảm đúng bằng số lượng đơn**, ghi `stock_movements` đúng 1 lần. | [ ] | |
| **UAT-FUL-03** | P0 | M3 | Vendor | `/vendor/orders/{id}` | 1. Tạo thêm 1 đơn `pending` khác (có thể kèm voucher để kiểm chứng chéo).<br>2. Bấm **Từ chối đơn** khi bỏ trống lý do.<br>3. Nhập lý do cụ thể rồi bấm **Từ chối đơn**. | Bỏ trống lý do bị chặn. Khi có lý do: đơn chuyển `rejected`, lý do hiển thị trên timeline, toàn bộ tồn giữ chỗ được nhả (`released`), `qty_on_hand` không bị trừ; nếu tất cả đơn con của đơn cha đều bị từ chối/hủy thì voucher cũng tự động hoàn lượt. | [ ] | |
| **UAT-FUL-04** | P0 | M3 | Customer / Vendor | `/customer/orders/{order}` | Kiểm tra đơn đa nhà bán `ORD-2026-1002` (Vendor 1 `shipped`, Vendor 2 `confirmed`). Sau đó hoàn tất lần lượt 2 đơn con (và kiểm tra trạng thái thanh toán của 1 đơn COD khi đạt `completed`). | Khi các đơn con ở trạng thái khác nhau đang xử lý → đơn cha là `processing`. Khi tất cả đơn con đạt `completed` → đơn cha tự động chuyển `completed` (và đơn COD tự đồng bộ `payment_status = paid`). | [ ] | |
| **UAT-FUL-05** | P1 | M3 | Ops / System | CLI (`orders:complete`) & `/vendor/orders/{id}` | Chạy `docker compose exec app php artisan orders:complete` (có thể thử `--days=0` trên đơn `delivered`). Thử cả lệnh CLI lẫn nút **Hoàn tất** trên 1 đơn `delivered` đang có yêu cầu trả hàng chưa kết thúc (`requested`/`approved`/`received`/`inspected`). | Các đơn con `delivered` không vướng trả hàng mở sẽ chuyển sang `completed` kèm `completed_at`; đơn đang có yêu cầu trả hàng mở được **giữ nguyên / chặn hoàn tất** ở cả CLI lẫn nút phía Vendor; chạy lại lần 2 là idempotent. | [ ] | |

---

### 4.8. Trả hàng, Kiểm tra Hoàn nhập Kho & Xác nhận Hoàn tiền — *Phụ trách: M2 (Trần Nhụy Tam Tử Phục)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-RET-01** | P0 | M2 | Customer | `/customer/orders/{order}` & `/customer/return-requests` | 1. Sử dụng đơn con vừa chuyển sang **`delivered`** trong vòng 7 ngày (ở `UAT-FUL-02`).<br>2. Mở chi tiết đơn `/customer/orders/{order}`, mở mục **Yêu cầu trả hàng**.<br>3. Nhập số lượng trả hợp lệ (> 0 và ≤ số lượng mua), nhập lý do và bấm **Gửi yêu cầu**.<br>4. Kiểm tra trên đơn đã `completed` (`ORD-2026-1001`). | Yêu cầu trả hàng được tạo ở trạng thái **Chờ xử lý** (`requested`), gửi thông báo cho chủ shop và hiện tại `/customer/return-requests`. Đơn đã `completed` không hiện form yêu cầu trả hàng (gửi request trực tiếp bị từ chối). | [ ] | |
| **UAT-RET-02** | P0 | M2 | Vendor | `/vendor/return-requests/{id}` | 1. Đăng nhập đúng Vendor sở hữu đơn → **Trả hàng** → mở chi tiết yêu cầu vừa tạo.<br>2. Bấm **Duyệt** (`requested` → `approved`).<br>3. Bấm **Xác nhận đã nhận hàng** (`approved` → `received`). | Trạng thái chuyển tuần tự **Đã chấp nhận** → **Đã nhận hàng trả**, gửi thông báo cho khách hàng. Vendor khác mở URL này bị **HTTP 403**. | [ ] | |
| **UAT-RET-03** | P0 | M2 | Vendor | `/vendor/return-requests/{id}` | 1. Ở trạng thái `received`, xem form **Kiểm tra hàng trả** liệt kê các Batch gốc đã xuất.<br>2. Thử nhập số lượng hoàn nhập lớn hơn số đã xuất của Batch.<br>3. Nhập số lượng hợp lệ (VD: nhập đủ để hoàn kho, hoặc `0` nếu hàng hỏng không nhập kho) và bấm **Xác nhận kiểm tra**.<br>4. Kiểm tra lại trang **Tồn kho** của Batch gốc. | Chặn số lượng vượt mức đã xuất của Batch và chặn lô đã hết hạn theo ngày VN. Khi hợp lệ: trạng thái chuyển **Đã kiểm tra hàng trả** (`inspected`); nếu nhập > 0 thì `qty_on_hand` của đúng Batch gốc tăng tương ứng đúng 1 lần; nếu nhập `0` thì không tăng tồn kho. | [ ] | |
| **UAT-RET-04** | P0 | M2 | Admin | `/admin/return-requests/{id}` | 1. Đăng nhập Admin → **Hoàn tiền** → mở yêu cầu ở `UAT-RET-03`.<br>2. Kiểm tra **Số tiền hoàn dự kiến** hiển thị.<br>3. Thử bấm **Ghi nhận hoàn tiền** khi bỏ trống mã tham chiếu hoặc chưa tick ô xác nhận đối chiếu.<br>4. Nhập mã tham chiếu duy nhất (VD: `REFUND-UAT-001`), tick xác nhận và bấm **Ghi nhận hoàn tiền**. | Thiếu mã tham chiếu hoặc thiếu xác nhận bị chặn. Khi hợp lệ: yêu cầu chuyển **Đã hoàn tiền** (`refunded`), gửi thông báo cho khách hàng, hiển thị mã tham chiếu, người xác nhận, thời gian và ghi **Nhật ký xử lý**. Không thể xác nhận lần 2 và không cho dùng trùng `REFUND-UAT-001` cho yêu cầu khác. | [ ] | |
| **UAT-RET-05** | P1 | M2 | Admin / Vendor | `/admin/return-requests/{id}` | Tạo thêm 1 yêu cầu trả hàng đang ở `requested` hoặc `approved` (chưa `inspected`) → Admin mở chi tiết yêu cầu này. | Admin **không thể** xác nhận hoàn tiền trước khi Vendor hoàn tất bước kiểm tra hàng trả (`inspected`). Vendor bấm **Từ chối** ở bước `requested` → yêu cầu chuyển `rejected`, gửi thông báo cho khách và đóng quy trình. | [ ] | |

---

### 4.9. Thông báo Trong Ứng dụng — *Phụ trách: M5 (Nguyễn Hoàng Thanh Ngân)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-NTF-01** | P1 | M5 | Vendor / Customer | `/notifications` & Header | Sau khi thực hiện các luồng đặt hàng (`UAT-ORD-02`), cập nhật trạng thái đơn (`UAT-FUL-02`), duyệt/từ chối sản phẩm (`UAT-CAT-04`), trả hàng/hoàn tiền (`UAT-RET-01..04`) và chi trả đối soát (`UAT-ADM-04`): đăng nhập từng tài khoản tương ứng và kiểm tra badge trên thanh menu + trang **Thông báo**. | - Chủ gian hàng nhận thông báo khi có đơn mới, yêu cầu trả hàng mới, sản phẩm được duyệt/từ chối/ẩn và kỳ đối soát đã `paid`.<br>- Khách hàng nhận thông báo khi trạng thái đơn đổi và khi trả hàng được duyệt/từ chối/hoàn tiền.<br>- Badge chưa đọc trên header khớp với *X chưa đọc* trên trang Thông báo. | [ ] | |
| **UAT-NTF-02** | P1 | M5 | Customer / Vendor | `/notifications` | 1. Bấm **Đánh dấu đã đọc** ở một thông báo chưa đọc.<br>2. Tải lại trang.<br>3. Thử gửi PATCH đánh dấu đọc ID thông báo thuộc về tài khoản khác. | Số chưa đọc trên trang và badge trên header giảm đi 1, thẻ đổi sang trạng thái *Đã đọc*. Người dùng không thể xem hoặc đánh dấu đọc thông báo của người khác (`403`/`404`). | [ ] | |

---

### 4.10. Giám sát Admin, Đối soát Tài chính (CSV) & Nhật ký Kiểm toán — *Phụ trách: M6 (Nguyễn Thụy Vân Trang)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-ADM-01** | P0 | M6 | Admin / Vendor | `/admin`, `/vendor` | 1. Đăng nhập Admin → mở `/admin`, đối chiếu GMV, Doanh thu hoa hồng sàn, Tổng đơn hàng, Số user/vendor.<br>2. Đăng nhập `vendor@beautypals.test` → mở `/vendor`, xem doanh thu 7 ngày và Top sản phẩm bán chạy. | Số liệu hiển thị rõ ràng, đúng định dạng tiền VNĐ và khớp với các đơn hàng thực tế trong DB; Vendor chỉ thấy số liệu của riêng gian hàng mình. | [ ] | |
| **UAT-ADM-02** | P1 | M6 | Admin | `/admin/orders` | 1. Mở `/admin/orders`.<br>2. Lọc theo Gian hàng, Trạng thái và khoảng ngày.<br>3. Bấm xem chi tiết 1 đơn con (`/admin/orders/{id}`). | Danh sách lọc chính xác, phân trang giữ tham số lọc; màn hình chi tiết hiển thị đầy đủ khách hàng, sản phẩm, phân bổ lô và timeline trạng thái. | [ ] | |
| **UAT-ADM-03** | P0 | M6 | Admin | `/admin/users` | 1. Mở `/admin/users`, tìm kiếm theo tên/email/SĐT và lọc theo vai trò/trạng thái.<br>2. Kiểm tra dòng tài khoản Admin đang đăng nhập.<br>3. Khóa 1 tài khoản thử nghiệm (bắt buộc nhập lý do), sau đó mở khóa lại kèm lý do. | Admin **không thể tự khóa chính mình** (không hiển thị form khóa trên dòng của bản thân). Khóa/mở khóa tài khoản khác yêu cầu lý do bắt buộc và ghi đầy đủ vào `/admin/audit-logs`. | [ ] | |
| **UAT-ADM-04** | P0 | M6 | Admin / Vendor | `/admin/settlements`, `/vendor/settlements`, `/vendor/settlements/{id}/export` | 1. Admin mở `/admin/settlements`, chọn khoảng ngày chứa `VO-2026-1001-A` (mặc định đầu tháng → hôm nay) và bấm **Chốt kỳ đối soát**.<br>2. Kiểm tra chi tiết kỳ của *BeautyPals Official Store*: đối chiếu `Gross Sales`, `Hoa hồng sàn`, `Tổng hoàn tiền`, `Net Payout`.<br>3. Bấm **Chốt kỳ đối soát** lần 2 cùng khoảng ngày → đánh dấu **Đã chi trả (`paid`)**.<br>4. Đăng nhập `vendor@beautypals.test` vào `/vendor/settlements/{id}`, bấm **Xuất báo cáo CSV** và mở bằng Excel; thử mở ID kỳ của Vendor 2. | - Đơn mẫu `VO-2026-1001-A` khớp từng đồng: Gross `730.000 ₫`, Hoa hồng `73.000 ₫`, Hoàn tiền `0 ₫`, Net `657.000 ₫` (bỏ qua đơn chưa `completed` hoặc còn trả hàng mở; khấu trừ `refunded`).<br>- Chốt lần 2 idempotent; đánh dấu `paid` lưu `paid_at` & gửi thông báo cho Vendor.<br>- File CSV tải về có UTF-8 BOM hiển thị đúng tiếng Việt trên Excel; kỳ của Vendor khác trả **403**. | [ ] | |
| **UAT-ADM-05** | P0 | M6 | Admin | `/admin/audit-logs` | 1. Mở `/admin/audit-logs`.<br>2. Lọc theo người thao tác, hành động, đối tượng và khoảng ngày.<br>3. Rà soát các sự kiện đã thực hiện trong buổi UAT (duyệt/khóa Vendor, khóa user, chốt/chi trả đối soát, xác nhận hoàn tiền). | Mọi thao tác nhạy cảm đều có bản ghi nhật ký đầy đủ actor, action, thời gian và dữ liệu `old_values`/`new_values` chính xác; Customer/Vendor truy cập `/admin/audit-logs` nhận **403**. | [ ] | |

---

### 4.11. Tương tác Khách hàng: Yêu thích, Đánh giá & SEO — *Phụ trách: M5 (Nguyễn Hoàng Thanh Ngân)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-ENG-01** | P1 | M5 | Customer | `/`, `/products`, `/products/{slug}`, `/customer/wishlist` | 1. Đăng nhập Customer → bấm biểu tượng trái tim `♡` trên 2 sản phẩm bất kỳ (trên trang chủ/catalog/PDP).<br>2. Mở `/customer/wishlist`, kiểm tra danh sách và thử bấm bỏ yêu thích 1 sản phẩm. | Biểu tượng đổi `♡` ↔ `♥` tức thì qua AJAX không tải lại trang, badge **Yêu thích** trên header cập nhật chính xác; `/customer/wishlist` hiển thị đúng các sản phẩm đã lưu. | [ ] | |
| **UAT-ENG-02** | P1 | M5 | Customer / Admin | `/customer/orders/{order}`, `/products/{slug}`, `/admin/reviews` | 1. Đăng nhập `customer@beautypals.test` → mở đơn đã hoàn tất `ORD-2026-1001` → gửi đánh giá `5 sao` + nhận xét cho sản phẩm trong đơn (thử gửi lần 2 cùng `order_item_id`).<br>2. Mở `/products/{slug}` tab **Đánh giá** và kiểm tra thẻ sản phẩm trên trang chủ/catalog.<br>3. Đăng nhập Admin → `/admin/reviews` → bấm **Ẩn** đánh giá vừa tạo, kiểm tra lại PDP rồi bấm **Hiện** lại. | Chỉ đơn đã `completed` mới cho gửi đánh giá (mỗi `order_item` tối đa 1 lần); điểm trung bình & thanh phân bố sao cập nhật chính xác trên PDP và thẻ sản phẩm. Khi Admin ẩn đánh giá, đánh giá biến mất khỏi trang công khai và điểm trung bình tự tính lại. | [ ] | |
| **UAT-ENG-03** | P2 | M5 | Customer / Guest | `/customer/orders`, `/sitemap.xml`, View Source | 1. Mở `/customer/orders` xem thanh tiến trình 4 bước (`Đặt hàng → Đóng gói → Vận chuyển → Hoàn tất`) của từng đơn con.<br>2. Mở `/sitemap.xml` và xem mã nguồn HTML (View Source) tại `/` & `/products/{slug}`. | Tiến trình 4 bước phản ánh đúng trạng thái từng đơn con (đơn hủy/từ chối hiện badge riêng). `/sitemap.xml` trả XML hợp lệ (`200`) liệt kê sản phẩm & gian hàng đã duyệt; PDP có đủ `<meta name="description">`, `<link rel="canonical">`, thẻ `og:*` & `product:price:*`; font `Be Vietnam Pro` tải hoàn toàn cục bộ từ `/fonts/*.woff2`. | [ ] | |

---

### 4.12. Giao diện, Responsive & Bảo mật UI — *Tổng hợp: M5 (Nguyễn Hoàng Thanh Ngân) · Thực hiện song song: M1–M6*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-UX-01** | P1 | M1–M6 *(M5 tổng hợp)* | All | Toàn bộ 6 gói FE (Mục 2.1) | Mỗi thành viên mở DevTools kiểm tra đúng gói màn hình phụ trách ở 3 độ rộng: **375 px** (Mobile), **768 px** (Tablet), **1280 px** (Desktop). | Không tràn chữ vỡ khung; chỉ 1 footer đồng bộ; phân trang không vỡ SVG; Admin Shell không chứa `<svg>`; bảng dữ liệu trên Mobile có thanh cuộn ngang đọc đủ cột; 2 nút trên thẻ sản phẩm & pop-up chọn phân loại bấm dễ dàng. | [ ] | |
| **UAT-UX-02** | P0 | M5 | Customer / Vendor | Form nhập liệu | Nhập chuỗi `<script>alert('xss')</script>` vào trường mô tả sản phẩm, địa chỉ trước sáp nhập, nhận xét đánh giá, lý do hủy đơn hoặc lý do trả hàng rồi xem lại trên trang chi tiết. | Chuỗi được hiển thị dạng văn bản thuần (escaped), **không thực thi** hộp thoại alert JavaScript. | [ ] | |
| **UAT-UX-03** | P1 | M5 | All | Trang lỗi (`403`, `404`, `500`) | Truy cập route trái quyền để kiểm tra trang `403`, truy cập URL không tồn tại để kiểm tra trang `404`, và kiểm tra cấu hình `APP_DEBUG=false` khi chạy bản nộp. | Trang `403` và `404` hiển thị giao diện nhất quán với ứng dụng có nút điều hướng quay lại; `500.blade.php` sẵn sàng hiển thị an toàn không lộ stack trace khi `APP_DEBUG=false`. | [ ] | |

---

## 5. Phạm vi Ngoài UAT (Out of Scope / Hướng phát triển tiếp theo)

Các hạng mục dưới đây không nằm trong phạm vi chấm lỗi UAT đợt hiện tại và được đưa vào backlog phát triển giai đoạn tiếp theo:
- Kết nối cổng thanh toán thật của bên thứ ba (VNPay/MoMo sandbox/production) thay cho cổng thanh toán mô phỏng HMAC-SHA256.
- Bộ lọc tìm kiếm mỹ phẩm nâng cao theo **Loại da (`skin_type_id`)** và **Loại trừ thành phần gây kích ứng** (Fragrance-free / Alcohol-free).
- Giao diện quản trị CRUD trực tiếp trên web cho **Voucher**, **Danh mục**, **Thương hiệu** và **Quy tắc hoa hồng** (hiện nạp qua migration/seeder).
- Tính phí vận chuyển động theo khu vực giao hàng và giỏ hàng tạm (session cart) cho khách vãng lai chưa đăng nhập.

---

## 6. Tổng hợp Kết quả UAT & Ký duyệt

### 6.1. Bảng tổng hợp theo 12 nhóm & người phụ trách

| Nhóm kiểm thử | Phụ trách | Tổng số TC | PASS | FAIL | BLOCKED | N/A | Ghi chú |
| --- | :---: | :---: | :---: | :---: | :---: | :---: | --- |
| 4.1. Xác thực, Quên mật khẩu & RBAC | M2 | 6 | | | | | |
| 4.2. Đăng ký & Kiểm duyệt Vendor | M3 | 5 | | | | | |
| 4.3. INCI, Sản phẩm, Catalog, Storefront & Pop-up | M4 | 7 | | | | | |
| 4.4. Tồn kho theo Lô, Nhập lô & Hết hạn | M4 | 5 | | | | | |
| 4.5. Giỏ hàng, Địa chỉ mới, Chọn món, Mua ngay & Voucher | M1 | 8 | | | | | |
| 4.6. Mô phỏng Thanh toán & HMAC | M1 | 4 | | | | | |
| 4.7. Xử lý Đơn hàng Vendor, Email & Complete | M3 | 5 | | | | | |
| 4.8. Trả hàng, Hoàn kho & Hoàn tiền | M2 | 5 | | | | | |
| 4.9. Thông báo Trong Ứng dụng | M5 | 2 | | | | | |
| 4.10. Giám sát Admin, Đối soát CSV & Audit | M6 | 5 | | | | | |
| 4.11. Yêu thích, Đánh giá & SEO | M5 | 3 | | | | | |
| 4.12. Giao diện, Responsive (6 gói FE) & Bảo mật | M5 *(+ M1–M6)* | 3 | | | | | |
| **Tổng cộng** | **M1–M6** | **58** | | | | | *Cập nhật kết quả tổng hợp vào [UAT_REPORT.md](UAT_REPORT.md)* |

### 6.2. Danh sách Lỗi phát hiện trong UAT (Defect Log)

| Mã lỗi | Mã TC / Gói FE | Mức độ (Blocker/High/Med/Low) | Mô tả ngắn | Người phụ trách sửa | Trạng thái |
| --- | --- | :---: | --- | :---: | --- |
| `UAT-BUG-01` | | | *(Ghi nhận khi phát sinh trong phiên test thủ công)* | | |

### 6.3. Xác nhận Nghiệm thu (Sign-off)

| Mã TV | Họ và tên | MSSV | Vai trò | Gói FE | Kết luận (Chấp nhận / Từ chối) | Ngày | Chữ ký |
| :---: | :--- | :---: | :--- | :---: | :---: | :---: | :---: |
| **M1** | Nguyễn Nữ Trà Giang | `24520418` | Trưởng nhóm · Điều phối UAT (Nhóm 4.5, 4.6) | FE-1 | | | |
| **M2** | Trần Nhụy Tam Tử Phục | `24521400` | Thành viên kiểm thử (Nhóm 4.1, 4.8) | FE-2 | | | |
| **M3** | Nguyễn Tiến Đạt | `24520285` | Thành viên kiểm thử (Nhóm 4.2, 4.7) | FE-3 | | | |
| **M4** | Nguyễn Vũ Duy | `24520394` | Thành viên kiểm thử (Nhóm 4.3, 4.4) | FE-4 | | | |
| **M5** | Nguyễn Hoàng Thanh Ngân | `24521129` | Thành viên kiểm thử (Nhóm 4.9, 4.11, 4.12) | FE-5 | | | |
| **M6** | Nguyễn Thụy Vân Trang | `24521818` | Phụ trách QA / Test (Nhóm 4.10 & Tổng hợp) | FE-6 | | | |
