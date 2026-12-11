# Tài Liệu Kiểm Thử Chấp Nhận Người Dùng (UAT) — BeautyPals

> **Dự án:** BeautyPals — Sàn thương mại điện tử mỹ phẩm đa nhà bán (IS207 — Lập trình ứng dụng Web · Nhóm 8)<br>
> **Giảng viên hướng dẫn:** ThS. Tạ Việt Phương<br>
> **Phiên bản đối chiếu:** UAT ngày 09/12 trên `main` tại `8cb85e1`. Mốc tiền-UAT `0167166`.<br>
> **Môi trường kiểm thử:** Docker Compose, PHP 8.4 và MySQL 8.0. Phiên M6 dùng `http://127.0.0.1:8082` và DB UAT riêng.<br>
> **Tài liệu báo cáo kết quả đi kèm:** [UAT_REPORT.md](UAT_REPORT.md)<br>
> **Ngày cập nhật:** 09/12/2026

---

## 1. Mục tiêu & Tiêu chí Chấp nhận (Exit Criteria)

Tài liệu này dùng để kiểm thử thủ công đầu-cuối (End-to-End User Acceptance Testing) theo góc nhìn của **4 vai trò** (`Guest`, `Customer`, `Vendor`, `Admin`) trên giao diện web và các lệnh tác vụ nền thực tế.

**Điều kiện đạt UAT:**
1. **100%** các kịch bản mức **Nghiêm trọng (Critical / P0)** đạt **PASS** (Đăng nhập/RBAC, Duyệt Vendor & Sản phẩm, FEFO/Đặt hàng/Hủy đơn, Vòng đời đơn hàng, Đối soát tài chính, Trả hàng & Hoàn tiền).
2. Không còn lỗi mức **High/Blocker** chưa được khắc phục; không phát sinh lỗi `HTTP 500`, không rò rỉ stack trace.
3. Số liệu tồn kho (`qty_on_hand`, `qty_reserved`) và tiền tệ (`subtotal`, `commission_amount`, `refund_total`, `net_payout`, `refund_amount`) khớp tuyệt đối (**dung sai 0 ₫**).
4. Toàn bộ bộ kiểm thử tự động song song đi kèm (`php artisan test`) đạt **100% PASS** (`309 passed / 2152 assertions`) và chuẩn hóa code (`./vendor/bin/pint --test`) đạt **217/217 file PASS**.

---

## 2. Phân công Thực hiện Kiểm thử UAT (Nhóm 8 — M1 đến M6)

Để đảm bảo tính khách quan, nhóm áp dụng **nguyên tắc kiểm thử chéo (Cross-Testing)**: mỗi thành viên chịu trách nhiệm kiểm thử độc lập các phân hệ do thành viên khác phát triển, đồng thời chụp ảnh màn hình / ghi log cho mọi ca `FAIL` hoặc ca `P0` trọng tâm và báo về **M6 (QA Lead)** tổng hợp vào [UAT_REPORT.md](UAT_REPORT.md).

### 2.1. Bảng phân công chi tiết 49 kịch bản UAT

| Thành viên | MSSV | Vai trò trong đợt UAT | Nhóm kịch bản phụ trách (Kiểm thử chéo) | Danh sách mã TC | Số TC |
| :--- | :---: | :--- | :--- | :--- | :---: |
| **M1 — Nguyễn Nữ Trà Giang** *(Trưởng nhóm)* | `24520418` | Điều phối UAT, kiểm thử luồng mua hàng & thanh toán | **4.5** Giỏ hàng, Địa chỉ, COD, FEFO & Hủy đơn<br>**4.6** Mô phỏng Thanh toán & Callback HMAC-SHA256 | `UAT-ORD-01`, `01B`, `02` → `05`<br>`UAT-PAY-01` → `03` | **9** |
| **M2 — Trần Nhụy Tam Tử Phục** | `24521400` | Kiểm thử Xác thực/RBAC & luồng Hậu mãi | **4.1** Xác thực, Tài khoản & Phân quyền RBAC<br>**4.8** Trả hàng, Hoàn nhập Kho & Hoàn tiền | `UAT-AUTH-01` → `05`<br>`UAT-RET-01` → `05` | **10** |
| **M3 — Nguyễn Tiến Đạt** | `24520285` | Kiểm thử kiểm duyệt Gian hàng & Vận hành đơn | **4.2** Đăng ký & Kiểm duyệt Gian hàng Vendor<br>**4.7** Vòng đời Xử lý Đơn hàng Vendor & `orders:complete` | `UAT-VND-01` → `05`<br>`UAT-FUL-01` → `05` | **10** |
| **M4 — Nguyễn Vũ Duy** | `24520394` | Kiểm thử Catalog/INCI & Tồn kho theo lô | **4.3** Thành phần INCI, Sản phẩm & Catalog<br>**4.4** Tồn kho theo Lô, Nhập lô & Hết hạn | `UAT-CAT-01` → `05`<br>`UAT-INV-01` → `05` | **10** |
| **M5 — Nguyễn Hoàng Thanh Ngân** | `24521129` | Kiểm thử Thông báo & Toàn diện UI/UX, Responsive | **4.9** Thông báo Trong Ứng dụng<br>**4.11** Giao diện, Responsive (`375/768/1280px`) & Bảo mật UI | `UAT-NTF-01` → `02`<br>`UAT-UX-01` → `03` | **5** *(+ rà soát responsive toàn app)* |
| **M6 — Nguyễn Thụy Vân Trang** *(QA Lead)* | `24521818` | Tổng hợp QA, kiểm thử Admin/Đối soát/Audit & Re-test | **4.10** Giám sát Admin, Đối soát Tài chính & Audit Log<br>+ Tổng hợp kết quả, quản lý Defect Log & chạy lại hồi quy | `UAT-ADM-01` → `05` | **5** *(+ tổng hợp 49 TC)* |
| **Tổng cộng** | | | **11 nhóm chức năng** | **49 kịch bản UAT** | **49** |

### 2.2. Quy trình phối hợp thực hiện
1. **Bước 1 — Dựng môi trường sạch (M1 điều phối):** Chạy `migrate:fresh --seed` trên Docker để cả nhóm dùng chung một mốc dữ liệu chuẩn.
2. **Bước 2 — Chạy kiểm thử theo phân công (M1–M6):** Thực hiện đúng trình tự phụ thuộc dữ liệu (khuyến nghị chạy Nhóm `4.1` → `4.4` trước, sau đó chạy luồng `4.5` → `4.8` → `4.9` → `4.10` → `4.11`).
3. **Bước 3 — Ghi nhận lỗi & sửa nhanh:** Khi gặp ca `FAIL`, ghi ngay mã lỗi vào mục **6.2 (Defect Log)** kèm bước tái hiện và ảnh chụp, gán đúng chủ module sửa.
4. **Bước 4 — Kiểm thử hồi quy & Ký duyệt (M6 + M1):** Chạy lại các ca bị lỗi + toàn bộ `php artisan test`, cập nhật kết quả cuối vào [UAT_REPORT.md](UAT_REPORT.md) và ký xác nhận.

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

Mở trình duyệt tại: `http://localhost:8081`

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
  - `ORD-2026-1001` (`VO-2026-1001-A`): đơn đã `completed` của Vendor 1 — Gross `730.000 ₫`, Hoa hồng `73.000 ₫` (10%), Net `657.000 ₫` (dùng đối chiếu kỳ đối soát).
  - `ORD-2026-1002`: đơn đa nhà bán (`VO-2026-1002-A` đang `shipped`, `VO-2026-1002-B` đang `confirmed`, đơn cha `processing`).
  - `ORD-2026-1003` (`VO-2026-1003-A`): đơn `pending` COD của Customer 2 tại Vendor 2.
  - `ORD-2026-1004` (`VO-2026-1004-A`): đơn `pending` VNPay của Customer 1 kèm giao dịch `VNPAY-2026-1004` (`450.000 ₫`, trạng thái `pending`) dùng thử mô phỏng thanh toán.
- **Lô hàng mẫu FEFO (`INN-GTC-50ML` — Vendor 1):**
  - `LOT-2026-001`: HSD +6 tháng, `qty_on_hand = 45`, `qty_reserved = 5`, khả dụng `40`.
  - `LOT-2026-002`: HSD +24 tháng, `qty_on_hand = 100`, `qty_reserved = 0`, khả dụng `100`.
- **Tỷ lệ hoa hồng mặc định:** `10.00%` (riêng `cham-soc-da-mat`: `12.00%`, `trang-diem`: `15.00%`, `cham-soc-co-the`: `10.00%`).
- **Luồng mua hàng trực tiếp trên web:** Khách vào `/products` → mở chi tiết sản phẩm `/products/{slug}` → chọn SKU còn hàng và bấm **Thêm vào giỏ** → quản lý địa chỉ tại `/customer/addresses` (hoặc thêm ngay trên `/customer/checkout`) → đặt hàng COD.

---

## 4. Kịch Bản Kiểm Thử UAT Chi Tiết

> **Quy ước cột Kết quả:** Điền `PASS`, `FAIL`, `BLOCKED` hoặc `N/A` kèm ngày thực hiện khi kiểm thử thủ công trên trình duyệt.

### 4.1. Xác thực, Tài khoản & Phân quyền (RBAC) — *Phụ trách: M2 (Trần Nhụy Tam Tử Phục)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-AUTH-01** | P0 | M2 | Guest | `/register` | 1. Mở `/register`.<br>2. Nhập họ tên, email mới chưa tồn tại, mật khẩu hợp lệ + xác nhận mật khẩu.<br>3. Bấm Đăng ký. | Tài khoản mới được tạo với vai trò `customer`, trạng thái `active`, chuyển vào `/customer`. Thử đăng ký lại cùng email hoặc lệch mật khẩu xác nhận → báo lỗi validation rõ ràng. | Chờ M2 xác nhận |  |
| **UAT-AUTH-02** | P0 | M2 | Guest | `/login` | 1. Đăng nhập lần lượt bằng `admin@beautypals.test`, `vendor@beautypals.test`, `customer@beautypals.test`.<br>2. Thử nút hiện/ẩn mật khẩu.<br>3. Bấm Đăng xuất. | Mỗi vai trò điều hướng đúng về `/admin`, `/vendor`, `/customer` với thanh menu tương ứng; nút hiện/ẩn mật khẩu hoạt động; đăng xuất xong không quay lại được trang bảo vệ. | Chờ M2 xác nhận |  |
| **UAT-AUTH-03** | P0 | M2 | Guest | `/login` | 1. Nhập đúng email `customer2@example.com` và nhập sai mật khẩu **5 lần liên tiếp**.<br>2. Tải lại trang `/login`.<br>3. Thử đăng nhập bằng tài khoản `admin@beautypals.test` đúng mật khẩu trên cùng máy. | Sau lần sai thứ 5, email `customer2@example.com` bị chặn tạm 15 phút và hiện đồng hồ đếm ngược (chỉ 1 khung lỗi, tải lại trang vẫn giữ đúng thời gian server). Tài khoản `admin@beautypals.test` vẫn đăng nhập bình thường. | Chờ M2 xác nhận |  |
| **UAT-AUTH-04** | P0 | M2 | Guest / Admin | `/login` & `/admin/users` | 1. Đăng nhập bằng `locked@beautypals.test` (mật khẩu đúng).<br>2. Ở trình duyệt khác: đăng nhập `customer2@example.com`, sau đó dùng Admin khóa tài khoản này rồi F5 trang của Customer 2. | `locked@beautypals.test` bị từ chối đăng nhập. Phiên đang mở của `customer2@example.com` tự động bị đăng xuất ngay ở request kế tiếp. *(Mở khóa lại sau khi test).* | Chờ M2 xác nhận |  |
| **UAT-AUTH-05** | P0 | M2 | Guest / Customer / Vendor / Admin | `/admin`, `/vendor`, `/customer` | 1. Guest truy cập `/admin`, `/vendor`, `/customer/cart`.<br>2. Customer truy cập `/admin`, `/vendor`.<br>3. Vendor truy cập `/admin`, `/customer/cart`.<br>4. Admin truy cập `/vendor`, `/customer/orders`. | Guest bị chuyển về `/login`. Mọi truy cập trái vai trò đều trả về trang **HTTP 403** thân thiện, không lộ dữ liệu nghiệp vụ. | Chờ M2 xác nhận |  |

---

### 4.2. Đăng ký & Kiểm duyệt Gian hàng Vendor — *Phụ trách: M3 (Nguyễn Tiến Đạt)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-VND-01** | P0 | M3 | Guest | `/vendor/register` | 1. Từ header/trang chủ bấm **Mở gian hàng** (`/vendor/register`).<br>2. Thử tải tệp sai định dạng (`.txt`/`.exe`) hoặc lớn hơn 5 MB.<br>3. Nhập đầy đủ thông tin cửa hàng mới + MST mới + tải tệp PDF/JPG hợp lệ (≤ 5 MB) và gửi. | Chặn tệp sai định dạng / quá 5 MB. Khi gửi hợp lệ: tạo tài khoản Vendor + gian hàng trạng thái `pending`, chuyển về `/vendor/pending`. File giấy phép không thể mở trực tiếp qua URL public. | Chờ M3 xác nhận |  |
| **UAT-VND-02** | P0 | M3 | Vendor (Pending) | `/vendor/pending`, `/vendor/products` | 1. Đăng nhập `vendor.pending@beautypals.test`.<br>2. Thử gõ trực tiếp `/vendor`, `/vendor/products`, `/vendor/orders`. | Chỉ xem được trang trạng thái chờ duyệt `/vendor/pending`; mọi đường dẫn quản lý cửa hàng đều bị chặn/chuyển hướng về `/vendor/pending`. | Chờ M3 xác nhận |  |
| **UAT-VND-03** | P0 | M3 | Admin / Customer | `/admin/vendors`, `/admin/vendors/{id}/license` | 1. Đăng nhập Admin → `/admin/vendors`, lọc trạng thái `pending`.<br>2. Mở chi tiết gian hàng vừa đăng ký và tải file giấy phép.<br>3. Sao chép URL tải giấy phép, đăng nhập bằng Customer rồi mở URL đó. | Admin tải được file giấy phép thành công (`200`). Customer hoặc Vendor khác mở cùng URL bị từ chối (`403`). | Chờ M3 xác nhận |  |
| **UAT-VND-04** | P0 | M3 | Admin / Vendor | `/admin/vendors/{id}`, `/vendor/pending` | 1. Admin bấm **Từ chối** khi bỏ trống lý do.<br>2. Nhập lý do cụ thể rồi bấm **Từ chối**.<br>3. Đăng nhập tài khoản Vendor bị từ chối (hoặc `vendor.rejected@example.com`), xem lý do và nộp lại hồ sơ (`POST /vendor/resubmit`). | Bỏ trống lý do bị chặn validation. Khi có lý do: trạng thái chuyển `rejected`, lưu lý do và ghi `audit_logs` với đúng `old_values` trước cập nhật. Vendor thấy rõ lý do từ chối và gửi lại hồ sơ chuyển về `pending`. | Chờ M3 xác nhận |  |
| **UAT-VND-05** | P0 | M3 | Admin / Vendor | `/admin/vendors/{id}` | 1. Admin bấm **Duyệt** gian hàng ở bước trên → đăng nhập lại Vendor đó.<br>2. Admin chuyển trạng thái gian hàng sang **Tạm khóa (Suspended)** kèm lý do → thử truy cập `/vendor` và tìm sản phẩm của shop trên `/products` & `/api/catalog/products`.<br>3. Admin khôi phục trạng thái duyệt. | Sau duyệt: Vendor vào được `/vendor`. Sau tạm khóa: Vendor bị chặn quản lý, sản phẩm ẩn khỏi catalog và không thêm giỏ được; mọi thao tác đổi trạng thái đều có dòng tương ứng trong `/admin/audit-logs`. | Chờ M3 xác nhận |  |

---

### 4.3. Thành phần INCI, Quản lý Sản phẩm & Kiểm duyệt Catalog — *Phụ trách: M4 (Nguyễn Vũ Duy)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-CAT-01** | P1 | M4 | Admin | `/admin/ingredients` | 1. Mở `/admin/ingredients`, tạo thành phần mới kèm alias.<br>2. Thử tạo lại đúng tên/alias đã tồn tại.<br>3. Sửa thành phần vừa tạo rồi xóa nó.<br>4. Thử xóa một thành phần đang gắn vào sản phẩm (VD: `Niacinamide`). | Tạo/sửa/xóa thành phần chưa dùng thành công. Trùng tên/alias bị chặn và giữ lại dữ liệu cũ. Thành phần đang gắn sản phẩm **không được phép xóa**. | Chờ M4 xác nhận |  |
| **UAT-CAT-02** | P0 | M4 | Vendor | `/vendor/products/create` | 1. Đăng nhập `vendor@beautypals.test` → `/vendor/products/create`.<br>2. Nhập tên, danh mục, thương hiệu, mô tả, thêm 1–2 SKU (giá nguyên VNĐ), tải ảnh hợp lệ (JPEG/PNG/WebP ≤ 5 MB).<br>3. Ô tìm thành phần gõ alias `Vitamin B3` (gọi `/ingredients/lookup`) và chọn `Niacinamide`.<br>4. Lưu nháp, sau đó bấm **Gửi duyệt**. | Tra cứu nhận diện được cả tên INCI lẫn alias không trùng lặp. Sản phẩm lưu thành công ở trạng thái `draft`, sau khi bấm Gửi duyệt chuyển `pending`. | Chờ M4 xác nhận |  |
| **UAT-CAT-03** | P0 | M4 | Vendor | `/vendor/products` | 1. Thử xóa một sản phẩm/SKU đã từng xuất hiện trong đơn hàng (VD: `INN-GTC-50ML`).<br>2. Sao chép URL sửa sản phẩm của Vendor 1, đăng nhập `vendor2@example.com` rồi mở URL đó. | Hệ thống chặn xóa SKU/sản phẩm đã phát sinh đơn hàng. Vendor 2 truy cập sản phẩm của Vendor 1 nhận `403`. | Chờ M4 xác nhận |  |
| **UAT-CAT-04** | P0 | M4 | Admin | `/admin/products` | 1. Đăng nhập Admin → `/admin/products`, lọc `pending`.<br>2. Mở sản phẩm vừa gửi ở `UAT-CAT-02`: thử Từ chối không lý do → từ chối có lý do → Vendor gửi duyệt lại → Admin bấm **Duyệt**.<br>3. Thử **Ẩn** (`hide`) sản phẩm đã duyệt kèm lý do, rồi **Khôi phục** (`restore`). | Trạng thái chuyển đúng luồng (`pending` → `rejected` → `pending` → `approved` → `hidden` → `approved`); từ chối/ẩn bắt buộc lý do; gửi thông báo cho chủ shop và lưu lịch sử kiểm duyệt đầy đủ. | Chờ M4 xác nhận |  |
| **UAT-CAT-05** | P0 | M4 | Guest | `/products`, `/products/{slug}` & `GET /api/catalog/products` | 1. Mở `/products` (chưa đăng nhập), lọc theo từ khóa, danh mục, thương hiệu, khoảng giá, `Chỉ sản phẩm còn hàng`, sắp xếp.<br>2. Bấm vào chi tiết sản phẩm `/products/{slug}` xem SKU, tồn khả dụng, HSD gần nhất và bảng thành phần INCI/Alias.<br>3. Thử gọi API `/api/catalog/products?q=%25&in_stock=1` và tham số sai `?sort=invalid`. | Trang web và API chỉ hiển thị sản phẩm `approved` của Vendor `approved` có SKU active; mở slug sản phẩm `draft`/`pending`/Vendor chưa duyệt trả **404**; ký tự `%`/`_` được xử lý literal; API nhận tham số sai trả **422**. | Chờ M4 xác nhận |  |

---

### 4.4. Tồn kho theo Lô, Nhập lô, Điều chỉnh Kho & Hết hạn Tự động — *Phụ trách: M4 (Nguyễn Vũ Duy)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-INV-01** | P0 | M4 | Vendor | `/vendor/inventory` | 1. Đăng nhập `vendor@beautypals.test` → **Tồn kho**.<br>2. Kiểm tra thứ tự hiển thị và số liệu lô `LOT-2026-001` vs `LOT-2026-002` của `INN-GTC-50ML`. | Danh sách sắp xếp theo HSD gần nhất lên trên (`LOT-2026-001` trước `LOT-2026-002`); cột `Có thể bán = Thực tế - Giữ chỗ` chính xác (`45 - 5 = 40`). | Chờ M4 xác nhận |  |
| **UAT-INV-02** | P0 | M4 | Vendor | `/vendor/inventory/{batch}` | 1. Mở **Xem / Điều chỉnh** của `LOT-2026-001`.<br>2. Nhập `+5`, lý do `Kiểm kê thừa 5 hộp` → Lưu.<br>3. Nhập `-3`, lý do `Hỏng vỏ hộp` → Lưu.<br>4. Thử các ca không hợp lệ: bỏ trống lý do, nhập `0`, nhập `1.5`, nhập số âm lớn hơn `(Thực tế - Giữ chỗ)`. | `+5` và `-3` cập nhật đúng `qty_on_hand`, giữ nguyên `qty_reserved` và ghi lịch sử `stock_movements` có delta, lý do, người thao tác, thời gian. Mọi ca sai (đặc biệt trừ xuống nhỏ hơn giữ chỗ) đều bị chặn không đổi DB. | Chờ M4 xác nhận |  |
| **UAT-INV-03** | P1 | M4 | Vendor 2 | `/vendor/inventory/{batch}` | Đăng nhập `vendor2@example.com`, mở trực tiếp URL lô `LOT-2026-001` thuộc Vendor 1. | Trả về HTTP **403**, không xem và không điều chỉnh được lô của cửa hàng khác. | Chờ M4 xác nhận |  |
| **UAT-INV-04** | P0 | M4 | Ops / System | CLI (`batches:expire`) | 1. Chạy `docker compose exec app php artisan batches:expire`.<br>2. (Tùy chọn test dữ liệu biên): tạo hoặc cập nhật 1 lô `active` có `exp_date = hôm nay` (theo `Asia/Ho_Chi_Minh`), chạy lại lệnh.<br>3. Chạy lệnh thêm lần nữa. | Lô `active` có HSD ≤ hôm nay chuyển `expired`, giữ nguyên số liệu lịch sử tồn, không đóng góp vào số lượng `Có thể bán` (`0`), bị loại khỏi `in_stock=1` và không thể thêm vào giỏ. Chạy lần 2 báo 0 lô mới (idempotent). | Chờ M4 xác nhận |  |
| **UAT-INV-05** | P0 | M4 | Vendor | `/vendor/inventory/create` | 1. Từ `/vendor/inventory`, bấm **+ Nhập lô mới**.<br>2. Chọn 1 SKU của cửa hàng, nhập mã lô mới, ngày SX, HSD > hôm nay, số lượng nhập (VD: `50`), ghi chú và bấm **Lưu lô hàng mới**.<br>3. Thử nhập trùng mã lô vừa tạo hoặc chọn HSD ≤ hôm nay. | Tạo thành công lô mới (`qty_on_hand = qty_received`, `qty_reserved = 0`, `status = active`) kèm lịch sử `inbound_purchase`. Trùng mã lô hoặc HSD không hợp lệ bị chặn; không cho phép nhập kho cho SKU cửa hàng khác (`403`). | Chờ M4 xác nhận |  |

---

### 4.5. Giỏ hàng Đa nhà bán, Địa chỉ, Đặt hàng COD, FEFO & Hủy đơn — *Phụ trách: M1 (Nguyễn Nữ Trà Giang)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-ORD-01** | P0 | M1 | Customer | `/products`, `/products/{slug}` & `/customer/cart` | 1. Đăng nhập `customer@beautypals.test`.<br>2. Vào `/products`, mở chi tiết ít nhất 2 sản phẩm thuộc **2 Vendor khác nhau** (VD: `INN-GTC-50ML` của Vendor 1 và `TO-NIA-30ML` của Vendor 2) và bấm **Thêm vào giỏ**.<br>3. Mở `/customer/cart`, kiểm tra badge số lượng trên header, cập nhật số lượng 1 dòng, thử nhập số lượng vượt tồn khả dụng, thử xóa 1 dòng rồi thêm lại. | Giỏ hiển thị gom nhóm rõ theo từng gian hàng, tính đúng tạm tính từng gian hàng và tổng giỏ hàng; badge giỏ hàng trên header khớp tổng số lượng. Cập nhật vượt tồn khả dụng bị từ chối và giữ nguyên số lượng cũ. | Chờ M1 xác nhận |  |
| **UAT-ORD-01B** | P0 | M1 | Customer | `/customer/addresses` & `/customer/checkout` | 1. Đăng nhập tài khoản Customer mới tạo ở `UAT-AUTH-01` (chưa có địa chỉ) → thêm sản phẩm vào giỏ → vào `/customer/checkout`.<br>2. Điền form thêm địa chỉ ngay trên trang Checkout và bấm **Lưu địa chỉ & Tiếp tục đặt hàng**.<br>3. Vào `/customer/addresses` thêm địa chỉ thứ 2, đổi địa chỉ mặc định, sửa và xóa 1 địa chỉ. | Địa chỉ đầu tiên tự đặt mặc định và quay thẳng về Checkout để đặt hàng; đổi mặc định không bị lỗi trùng khóa; xóa mặc định tự nâng địa chỉ còn lại; Customer khác truy cập/sửa/xóa địa chỉ nhận **403**. | Chờ M1 xác nhận |  |
| **UAT-ORD-02** | P0 | M1 | Customer | `/customer/checkout` | 1. Từ giỏ hàng đa nhà bán ở `UAT-ORD-01`, bấm **Tiến hành đặt hàng COD**.<br>2. Kiểm tra địa chỉ mặc định, chọn địa chỉ giao hàng.<br>3. Bấm **Đặt hàng COD** (thử bấm nhanh 2 lần liên tiếp). | Nút chuyển sang *Đang xử lý đơn hàng...* và tự khóa chống bấm đúp; hệ thống tạo đúng **1 đơn cha** tách thành **2 đơn con** tương ứng 2 Vendor, giỏ hàng được làm trống, chụp `commission_rate` và `commission_amount` tại thời điểm đặt. | Chờ M1 xác nhận |  |
| **UAT-ORD-03** | P0 | M1 | Customer / Vendor | `/vendor/inventory` & `/vendor/orders/{id}` | 1. Đặt đơn mới cho SKU `INN-GTC-50ML` với số lượng lớn hơn phần khả dụng của `LOT-2026-001` (VD: đặt `45` khi `LOT-2026-001` còn khả dụng `40` và `LOT-2026-002` còn `100`).<br>2. Mở chi tiết đơn phía Vendor 1 (`/vendor/orders/{id}`) và trang **Tồn kho**. | Phân bổ FEFO giữ chỗ (`held`) hết phần khả dụng của **lô gần hạn (`LOT-2026-001`) trước**, phần còn lại mới lấy từ **lô xa hạn (`LOT-2026-002`)**; `qty_reserved` tăng tương ứng, `qty_on_hand` chưa bị trừ. | Chờ M1 xác nhận |  |
| **UAT-ORD-04** | P0 | M1 | Customer | `/customer/orders/{order}` | 1. Mở chi tiết đơn COD vừa đặt ở `UAT-ORD-02` (tất cả đơn con đang `pending`).<br>2. Nhập lý do hủy và bấm **Hủy đơn hàng**.<br>3. Kiểm tra lại trang Tồn kho của các Vendor liên quan.<br>4. Mở đơn `ORD-2026-1002` (đã `confirmed`/`shipped`) và 1 đơn thanh toán online đã `paid`. | Đơn COD `pending` hủy thành công, tất cả đơn con chuyển `cancelled`, toàn bộ tồn giữ chỗ (`qty_reserved`) được nhả về ban đầu (`released`). Đơn đã xử lý hoặc đơn online đã thanh toán `paid` **không cho phép tự hủy**. | Chờ M1 xác nhận |  |
| **UAT-ORD-05** | P0 | M1 | Concurrency (CLI) | `tests/Load/S5CheckoutConcurrency.php` | Chạy 20 worker trên MySQL thử nghiệm riêng khi tồn khả dụng = 1. Harness và seeder gốc dùng tồn 5 (xem `UAT-M6-02`). | Đúng **1 request** đặt hàng thành công, các request tranh chấp còn lại bị từ chối sạch do hết tồn; không âm kho, không oversell. | Chờ M1 xác nhận | CLI PASS ở tồn 1 (1 thành công, 19 hết hàng, 0 lỗi). [Minh chứng đợt 09/12](UAT_REPORT.md#33-minh-chứng-đợt-09122026) |

---

### 4.6. Mô phỏng Cổng Thanh toán & Callback HMAC-SHA256 — *Phụ trách: M1 (Nguyễn Nữ Trà Giang)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-PAY-01** | P1 | M1 | Customer | `/customer/payments/simulator` | 1. Đăng nhập `customer@beautypals.test` → vào **Thanh toán trực tuyến (Mô phỏng)**.<br>2. Mở cổng của đơn `ORD-2026-1004` (`VNPAY-2026-1004`).<br>3. Bấm **Thử Chữ ký sai (403)**. | Callback bị từ chối (chữ ký HMAC-SHA256 không hợp lệ); trạng thái Payment và Order vẫn giữ `PENDING`. | Chờ M1 xác nhận |  |
| **UAT-PAY-02** | P1 | M1 | Customer | `/customer/payments/{id}/gateway` | 1. Trên cùng giao dịch, bấm **Giả lập Thất bại (FAILED)**.<br>2. Bấm **Khởi tạo giao dịch mới** để tạo `txn_ref` mới. | Payment cũ chuyển `FAILED`, đơn vẫn cho phép khởi tạo phiên mới với mã `txn_ref` khác ở trạng thái `PENDING`. | Chờ M1 xác nhận |  |
| **UAT-PAY-03** | P0 | M1 | Customer | `/customer/payments/{id}/gateway` | 1. Trên giao dịch `PENDING` mới, bấm **Giả lập Thành công (PAID)**.<br>2. Ghi nhận `paid_at`, sau đó bấm **Giả lập Thành công (PAID)** lần thứ 2 liên tiếp. | Lần 1: Payment và `orders.payment_status` cùng chuyển `PAID`, lưu `paid_at`. Lần 2: xử lý **idempotent theo `txn_ref`**, không sinh lỗi và không thay đổi `paid_at`. | Chờ M1 xác nhận |  |

---

### 4.7. Vòng đời Xử lý Đơn hàng phía Vendor & Tự động Hoàn tất — *Phụ trách: M3 (Nguyễn Tiến Đạt)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-FUL-01** | P0 | M3 | Vendor | `/vendor/orders` | 1. Đăng nhập `vendor@beautypals.test` → **Đơn hàng**.<br>2. Lọc theo trạng thái `pending` và thử chuyển trang (nếu có nhiều trang).<br>3. Thử mở URL đơn `VO-2026-1003-A` (thuộc Vendor 2). | Chỉ hiển thị đơn của Vendor 1, bộ lọc giữ nguyên khi phân trang. Mở đơn thuộc Vendor 2 trả về **HTTP 403**. | Chờ M3 xác nhận |  |
| **UAT-FUL-02** | P0 | M3 | Vendor | `/vendor/orders/{id}` | 1. Mở 1 đơn `pending` mới đặt ở Nhóm 4.5.<br>2. Ghi lại `qty_on_hand` và `qty_reserved` của các lô phân bổ.<br>3. Chuyển tuần tự: **Xác nhận** (`confirmed`) → **Đóng gói** (`packed`) → **Giao hàng** (`shipped`) → **Đã giao** (`delivered`). | Chỉ hiển thị nút trạng thái kế tiếp hợp lệ; timeline ghi đủ người xử lý và thời gian. Ngay khi chuyển sang `shipped`: phân bổ chuyển `committed`, **`qty_on_hand` và `qty_reserved` giảm đúng bằng số lượng đơn**, ghi `stock_movements` đúng 1 lần. | Chờ M3 xác nhận |  |
| **UAT-FUL-03** | P0 | M3 | Vendor | `/vendor/orders/{id}` | 1. Tạo thêm 1 đơn `pending` khác.<br>2. Bấm **Từ chối đơn** khi bỏ trống lý do.<br>3. Nhập lý do cụ thể rồi bấm **Từ chối đơn**. | Bỏ trống lý do bị chặn. Khi có lý do: đơn chuyển `rejected`, lý do hiển thị trên timeline, toàn bộ tồn giữ chỗ được nhả (`released`), `qty_on_hand` không bị trừ. | Chờ M3 xác nhận |  |
| **UAT-FUL-04** | P0 | M3 | Customer / Vendor | `/customer/orders/{order}` | Kiểm tra đơn đa nhà bán `ORD-2026-1002` (Vendor 1 `shipped`, Vendor 2 `confirmed`). Sau đó hoàn tất lần lượt 2 đơn con (và kiểm tra trạng thái thanh toán của 1 đơn COD khi đạt `completed`). | Khi các đơn con ở trạng thái khác nhau đang xử lý → đơn cha là `processing`. Khi tất cả đơn con đạt `completed` → đơn cha tự động chuyển `completed` (và đơn COD tự đồng bộ `payment_status = paid`). | Chờ M3 xác nhận |  |
| **UAT-FUL-05** | P1 | M3 | Ops / System | CLI (`orders:complete`) & `/vendor/orders/{id}` | Chạy `docker compose exec app php artisan orders:complete` (có thể thử `--days=0` trên đơn `delivered`). Thử cả lệnh CLI lẫn nút **Hoàn tất** trên 1 đơn `delivered` đang có yêu cầu trả hàng chưa kết thúc (`requested`/`approved`/`received`/`inspected`). | Các đơn con `delivered` không vướng trả hàng mở sẽ chuyển sang `completed` kèm `completed_at`; đơn đang có yêu cầu trả hàng mở được **giữ nguyên / chặn hoàn tất** ở cả CLI lẫn nút phía Vendor; chạy lại lần 2 là idempotent. | Chờ M3 xác nhận |  |

---

### 4.8. Trả hàng, Kiểm tra Hoàn nhập Kho & Xác nhận Hoàn tiền (S4-06) — *Phụ trách: M2 (Trần Nhụy Tam Tử Phục)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-RET-01** | P0 | M2 | Customer | `/customer/orders/{order}` & `/customer/return-requests` | 1. Sử dụng đơn con vừa chuyển sang **`delivered`** trong vòng 7 ngày (ở `UAT-FUL-02`).<br>2. Mở chi tiết đơn `/customer/orders/{order}`, mở mục **Yêu cầu trả hàng**.<br>3. Nhập số lượng trả hợp lệ (> 0 và ≤ số lượng mua), nhập lý do và bấm **Gửi yêu cầu**.<br>4. Kiểm tra trên đơn đã `completed` (`ORD-2026-1001`). | Yêu cầu trả hàng được tạo ở trạng thái **Chờ xử lý** (`requested`), gửi thông báo cho chủ shop và hiện tại `/customer/return-requests`. Đơn đã `completed` không hiện form yêu cầu trả hàng (gửi request trực tiếp bị từ chối). | Chờ M2 xác nhận |  |
| **UAT-RET-02** | P0 | M2 | Vendor | `/vendor/return-requests/{id}` | 1. Đăng nhập đúng Vendor sở hữu đơn → **Trả hàng** → mở chi tiết yêu cầu vừa tạo.<br>2. Bấm **Duyệt** (`requested` → `approved`).<br>3. Bấm **Xác nhận đã nhận hàng** (`approved` → `received`). | Trạng thái chuyển tuần tự **Đã chấp nhận** → **Đã nhận hàng trả**, gửi thông báo cho khách hàng. Vendor khác mở URL này bị **HTTP 403**. | Chờ M2 xác nhận |  |
| **UAT-RET-03** | P0 | M2 | Vendor | `/vendor/return-requests/{id}` | 1. Ở trạng thái `received`, xem form **Kiểm tra hàng trả** liệt kê các Batch gốc đã xuất.<br>2. Thử nhập số lượng hoàn nhập lớn hơn số đã xuất của Batch.<br>3. Nhập số lượng hợp lệ (VD: nhập đủ để hoàn kho, hoặc `0` nếu hàng hỏng không nhập kho) và bấm **Xác nhận kiểm tra**.<br>4. Kiểm tra lại trang **Tồn kho** của Batch gốc. | Chặn số lượng vượt mức đã xuất của Batch và chặn lô đã hết hạn theo ngày VN. Khi hợp lệ: trạng thái chuyển **Đã kiểm tra hàng trả** (`inspected`); nếu nhập > 0 thì `qty_on_hand` của đúng Batch gốc tăng tương ứng đúng 1 lần; nếu nhập `0` thì không tăng tồn kho. | Chờ M2 xác nhận |  |
| **UAT-RET-04** | P0 | M2 | Admin | `/admin/return-requests/{id}` | 1. Đăng nhập Admin → **Hoàn tiền** → mở yêu cầu ở `UAT-RET-03`.<br>2. Kiểm tra **Số tiền hoàn dự kiến** hiển thị.<br>3. Thử bấm **Ghi nhận hoàn tiền** khi bỏ trống mã tham chiếu hoặc chưa tick ô xác nhận đối chiếu.<br>4. Nhập mã tham chiếu duy nhất (VD: `REFUND-UAT-001`), tick xác nhận và bấm **Ghi nhận hoàn tiền**. | Thiếu mã tham chiếu hoặc thiếu xác nhận bị chặn. Khi hợp lệ: yêu cầu chuyển **Đã hoàn tiền** (`refunded`), gửi thông báo cho khách hàng, hiển thị mã tham chiếu, người xác nhận, thời gian và ghi **Nhật ký xử lý**. Không thể xác nhận lần 2 và không cho dùng trùng `REFUND-UAT-001` cho yêu cầu khác. | Chờ M2 xác nhận |  |
| **UAT-RET-05** | P1 | M2 | Admin / Vendor | `/admin/return-requests/{id}` | Tạo thêm 1 yêu cầu trả hàng đang ở `requested` hoặc `approved` (chưa `inspected`) → Admin mở chi tiết yêu cầu này. | Admin **không thể** xác nhận hoàn tiền trước khi Vendor hoàn tất bước kiểm tra hàng trả (`inspected`). Vendor bấm **Từ chối** ở bước `requested` → yêu cầu chuyển `rejected`, gửi thông báo cho khách và đóng quy trình. | Chờ M2 xác nhận |  |

---

### 4.9. Thông báo Trong Ứng dụng (S4-07) — *Phụ trách: M5 (Nguyễn Hoàng Thanh Ngân)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-NTF-01** | P1 | M5 | Vendor / Customer | `/notifications` & Header | Sau khi thực hiện các luồng đặt hàng (`UAT-ORD-02`), cập nhật trạng thái đơn (`UAT-FUL-02`), duyệt/từ chối sản phẩm (`UAT-CAT-04`), trả hàng/hoàn tiền (`UAT-RET-01..04`) và chi trả đối soát (`UAT-ADM-04`): đăng nhập từng tài khoản tương ứng và kiểm tra badge trên thanh menu + trang **Thông báo**. | - Chủ gian hàng nhận thông báo khi có đơn mới, yêu cầu trả hàng mới, sản phẩm được duyệt/từ chối/ẩn và kỳ đối soát đã `paid`.<br>- Khách hàng nhận thông báo khi trạng thái đơn đổi và khi trả hàng được duyệt/từ chối/hoàn tiền.<br>- Badge chưa đọc trên header khớp với *X chưa đọc* trên trang Thông báo. | Chờ M5 xác nhận |  |
| **UAT-NTF-02** | P1 | M5 | Customer / Vendor | `/notifications` | 1. Bấm **Đánh dấu đã đọc** ở một thông báo chưa đọc.<br>2. Tải lại trang.<br>3. Thử gửi PATCH đánh dấu đọc ID thông báo thuộc về tài khoản khác. | Số chưa đọc trên trang và badge trên header giảm đi 1, thẻ đổi sang trạng thái *Đã đọc*. Người dùng không thể xem hoặc đánh dấu đọc thông báo của người khác (`403`/`404`). | Chờ M5 xác nhận |  |

---

### 4.10. Giám sát Admin, Đối soát Tài chính & Nhật ký Kiểm toán (Audit Log) — *Phụ trách: M6 (Nguyễn Thụy Vân Trang)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-ADM-01** | P0 | M6 | Admin / Vendor | `/admin`, `/vendor` | 1. Đăng nhập Admin → mở `/admin`, đối chiếu GMV, Doanh thu hoa hồng sàn, Tổng đơn hàng, Số user/vendor.<br>2. Đăng nhập `vendor@beautypals.test` → mở `/vendor`, xem doanh thu 7 ngày và Top sản phẩm bán chạy. | Số liệu hiển thị rõ ràng, đúng định dạng tiền VNĐ và khớp với các đơn hàng thực tế trong DB; Vendor chỉ thấy số liệu của riêng gian hàng mình. | PASS | GMV 2.470.000 ₫, hoa hồng 247.000 ₫ và dashboard từng gian hàng khớp dữ liệu. [Minh chứng đợt 09/12](UAT_REPORT.md#33-minh-chứng-đợt-09122026) |
| **UAT-ADM-02** | P1 | M6 | Admin | `/admin/orders` | 1. Mở `/admin/orders`.<br>2. Lọc theo Gian hàng, Trạng thái và khoảng ngày.<br>3. Bấm xem chi tiết 1 đơn con (`/admin/orders/{id}`). | Danh sách lọc chính xác, phân trang giữ tham số lọc; màn hình chi tiết hiển thị đầy đủ khách hàng, sản phẩm, phân bổ lô và timeline trạng thái. | PASS | Đúng bộ lọc, trang 2 giữ tham số, chi tiết có khách hàng, SKU, lô và timeline. |
| **UAT-ADM-03** | P0 | M6 | Admin | `/admin/users` | 1. Mở `/admin/users`, tìm kiếm theo tên/email/SĐT và lọc theo vai trò/trạng thái.<br>2. Kiểm tra dòng tài khoản Admin đang đăng nhập.<br>3. Khóa 1 tài khoản thử nghiệm (bắt buộc nhập lý do), sau đó mở khóa lại kèm lý do. | Admin **không thể tự khóa chính mình** (không hiển thị form khóa trên dòng của bản thân). Khóa/mở khóa tài khoản khác yêu cầu lý do bắt buộc và ghi đầy đủ vào `/admin/audit-logs`. | PASS | Tìm đúng tài khoản. Trạng thái Active → Locked → Active, có lý do và audit. |
| **UAT-ADM-04** | P0 | M6 | Admin / Vendor | `/admin/settlements`, `/vendor/settlements` | 1. Admin mở `/admin/settlements`, chọn khoảng ngày chứa `VO-2026-1001-A` (mặc định đầu tháng → hôm nay) và bấm **Chốt kỳ đối soát**.<br>2. Kiểm tra chi tiết kỳ của *BeautyPals Official Store*: đối chiếu `Gross Sales`, `Hoa hồng sàn`, `Tổng hoàn tiền`, `Net Payout`.<br>3. Bấm **Chốt kỳ đối soát** lần 2 cùng khoảng ngày.<br>4. Bấm đánh dấu **Đã chi trả (`paid`)**.<br>5. Đăng nhập `vendor@beautypals.test` vào `/vendor/settlements`, và thử mở ID kỳ của Vendor 2 (nếu có). | - Đơn mẫu `VO-2026-1001-A` khớp từng đồng: Gross `730.000 ₫`, Hoa hồng `73.000 ₫`, Hoàn tiền `0 ₫`, Net `657.000 ₫` (bỏ qua đơn chưa `completed` hoặc đang có yêu cầu trả hàng mở; nếu đơn đã có hoàn tiền `refunded` thì tự khấu trừ vào `refund` và `net_payout`).<br>- Chốt lần 2 không tạo dòng trùng.<br>- Đánh dấu `paid` chuyển trạng thái thành `PAID`, lưu `paid_at`, gửi thông báo cho Vendor.<br>- Vendor chỉ xem được kỳ của mình (kỳ cửa hàng khác trả **403**). | PASS | Thực trả 657.000 ₫. Chốt lại giữ một dòng, có thông báo chi trả và HTTP 403 khi mở kỳ của Vendor khác. [Minh chứng đợt 09/12](UAT_REPORT.md#33-minh-chứng-đợt-09122026) |
| **UAT-ADM-05** | P0 | M6 | Admin | `/admin/audit-logs` | 1. Mở `/admin/audit-logs`.<br>2. Lọc theo người thao tác, hành động, đối tượng và khoảng ngày.<br>3. Rà soát các sự kiện đã thực hiện trong buổi UAT (duyệt/khóa Vendor, khóa user, chốt/chi trả đối soát, xác nhận hoàn tiền). | Mọi thao tác nhạy cảm đều có bản ghi nhật ký đầy đủ actor, action, thời gian và dữ liệu `old_values`/`new_values` chính xác; Customer/Vendor truy cập `/admin/audit-logs` nhận **403**. | PASS | Đủ sự kiện và giá trị cũ/mới. Vendor và Customer nhận HTTP 403. [Minh chứng đợt 09/12](UAT_REPORT.md#33-minh-chứng-đợt-09122026) |

---

### 4.11. Giao diện, Responsive & Bảo mật Cơ bản — *Phụ trách: M5 (Nguyễn Hoàng Thanh Ngân)*

| Mã TC | Ưu tiên | Phụ trách | Vai trò | Màn hình / Endpoint | Các bước thực hiện | Kết quả mong đợi | Kết quả | Ghi chú |
| --- | :---: | :---: | --- | --- | --- | --- | :---: | --- |
| **UAT-UX-01** | P1 | M5 | All | Các trang chính | Mở DevTools kiểm tra giao diện ở 3 độ rộng: **375 px** (Mobile), **768 px** (Tablet), **1280 px** (Desktop) trên Trang chủ, Catalog, Giỏ hàng, Checkout, Đơn hàng, Trả hàng, Thông báo, Tồn kho, Đối soát. | Không tràn chữ vỡ khung; chỉ 1 footer đồng bộ; phân trang không vỡ SVG; bảng dữ liệu trên Mobile có thanh cuộn ngang đọc đủ cột; nút thao tác bấm dễ dàng. | Chờ M5 xác nhận | Chờ kết quả và ảnh ở 375, 768 và 1280 px. |
| **UAT-UX-02** | P0 | M5 | Customer / Vendor | Form nhập liệu | Nhập chuỗi `<script>alert('xss')</script>` vào trường mô tả sản phẩm, lý do hủy đơn hoặc lý do trả hàng rồi xem lại trên trang chi tiết. | Chuỗi được hiển thị dạng văn bản thuần (escaped), **không thực thi** hộp thoại alert JavaScript. | Chờ M5 xác nhận |  |
| **UAT-UX-03** | P1 | M5 | All | Trang lỗi (`403`, `404`, `500`) | Truy cập route trái quyền để kiểm tra trang `403`, truy cập URL không tồn tại để kiểm tra trang `404`, và kiểm tra cấu hình `APP_DEBUG=false` khi chạy bản nộp. | Trang `403` và `404` hiển thị giao diện nhất quán với ứng dụng có nút điều hướng quay lại; `500.blade.php` sẵn sàng hiển thị an toàn không lộ stack trace khi `APP_DEBUG=false`. | Chờ M5 xác nhận |  |

---

## 5. Phạm vi Ngoài UAT (Out of Scope / Hướng phát triển mở rộng)

Các hạng mục dưới đây đã được thiết kế bảng CSDL/Model nền tảng nhưng nằm trong danh sách **hoãn / hướng phát triển mở rộng** theo kế hoạch dự án, **không thuộc phạm vi chấm lỗi UAT đợt này**:
- Giao diện người dùng nhập mã giảm giá (**Voucher**) trực tiếp khi checkout (`S4-01`).
- Giao diện **Đánh giá sản phẩm** (`S4-03`) và **Danh sách yêu thích / Wishlist** (`S4-04`).

---

## 6. Tổng hợp Kết quả UAT & Ký duyệt

### 6.1. Bảng tổng hợp theo nhóm & người phụ trách

| Nhóm kiểm thử | Phụ trách | Tổng số TC | PASS thủ công | Chờ xác nhận | Ghi chú |
| --- | :---: | ---: | ---: | ---: | --- |
| 4.1. Xác thực & RBAC | M2 | 5 | 0 | 5 |  |
| 4.2. Đăng ký & Kiểm duyệt Vendor | M3 | 5 | 0 | 5 |  |
| 4.3. INCI, Sản phẩm & Catalog | M4 | 5 | 0 | 5 |  |
| 4.4. Tồn kho theo Lô, Nhập lô & Hết hạn | M4 | 5 | 0 | 5 |  |
| 4.5. Giỏ hàng, Địa chỉ, COD, FEFO & Hủy đơn | M1 | 6 | 0 | 6 | `UAT-ORD-05` có CLI PASS. Chờ M1 xác nhận. |
| 4.6. Mô phỏng Thanh toán & HMAC | M1 | 3 | 0 | 3 |  |
| 4.7. Xử lý Đơn hàng Vendor & Complete | M3 | 5 | 0 | 5 |  |
| 4.8. Trả hàng, Hoàn kho & Hoàn tiền | M2 | 5 | 0 | 5 |  |
| 4.9. Thông báo Trong Ứng dụng | M5 | 2 | 0 | 2 |  |
| 4.10. Giám sát Admin, Đối soát & Audit | M6 | 5 | 5 | 0 |  |
| 4.11. Giao diện, Responsive & Bảo mật | M5 | 3 | 0 | 3 | `UAT-UX-01` chờ ảnh ba độ rộng. |
| **Tổng cộng** | **M1–M6** | **49** | **5** | **44** | 47 Auto-PASS tiền-UAT và 1 CLI PASS trong đợt 09/12. [Báo cáo](UAT_REPORT.md) |

### 6.2. Danh sách Lỗi phát hiện trong UAT (Defect Log)

| Mã lỗi | Mã TC liên quan | Mức độ (Blocker/High/Med/Low) | Mô tả ngắn | Người phụ trách sửa | Trạng thái |
| --- | --- | :---: | --- | :---: | --- |
| `UAT-M6-01` | `UAT-ADM-05` | Low | Thông báo thành công bị lặp khi duyệt hoặc khóa Vendor demo. | M3 · Đạt (đề xuất) | Mở |
| `UAT-M6-02` | `UAT-ORD-05` | Medium | Seeder và harness gốc cố định tồn 5, còn kịch bản yêu cầu tồn 1. | M1 · Giang (đề xuất) | Mở |

### 6.3. Xác nhận Nghiệm thu (Sign-off)

**Chờ ký duyệt.** M6 đã có 5 kết quả thủ công. Còn 44 ca chờ M1–M5 xác nhận.

| Mã TV | Họ và tên | MSSV | Vai trò | Kết luận (Chấp nhận / Từ chối) | Ngày | Chữ ký |
| :---: | :--- | :---: | :--- | :---: | :---: | :---: |
| **M1** | Nguyễn Nữ Trà Giang | `24520418` | Trưởng nhóm · Điều phối UAT | | | |
| **M2** | Trần Nhụy Tam Tử Phục | `24521400` | Thành viên kiểm thử (Nhóm 4.1, 4.8) | | | |
| **M3** | Nguyễn Tiến Đạt | `24520285` | Thành viên kiểm thử (Nhóm 4.2, 4.7) | | | |
| **M4** | Nguyễn Vũ Duy | `24520394` | Thành viên kiểm thử (Nhóm 4.3, 4.4) | | | |
| **M5** | Nguyễn Hoàng Thanh Ngân | `24521129` | Thành viên kiểm thử (Nhóm 4.9, 4.11) | | | |
| **M6** | Nguyễn Thụy Vân Trang | `24521818` | Phụ trách QA / Test (Nhóm 4.10 & Tổng hợp) | | | |
