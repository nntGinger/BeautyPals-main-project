# BeautyPals — Sprint 5 / M3
## S5-07: Báo cáo kiểm thử Checkout & FEFO đồng thời

**Ngày kiểm thử:** 29/11/2026  
**Nhánh triển khai:** `feat/s5-07-mysql-concurrency`  
**Trạng thái:** Đạt trên các kịch bản đã chạy; cần chạy kiểm thử hồi quy tổng thể và review PR trước khi merge.

### 1. Mục tiêu và phạm vi

- Xác minh nhiều khách hàng cùng đặt một SKU trong điều kiện số lượng tồn khả dụng giới hạn.
- Kiểm tra khả năng bảo toàn dữ liệu của luồng `CheckoutService::place()` → `ReservationService::reserve()` sử dụng MySQL/InnoDB và `SELECT ... FOR UPDATE` trên tồn kho.
- Kiểm tra `idempotency_key`: nhiều request đồng thời của cùng một khách hàng phải trả về cùng một Order, không tạo đơn hay phân bổ tồn kho trùng.
- Ghi nhận deadlock, lỗi nghiệp vụ và đối chiếu bảng `orders`, `vendor_orders`, `payments`, `order_item_allocations`, `stock_movements`, `batches`.

**Giới hạn kiểm thử:** Chạy trực tiếp service từ các PHP CLI worker, **không** phải HTTP load test qua Nginx hoặc giao diện web. Đây là các lần chạy cụ thể, chưa phải chứng minh tuyệt đối không thể có deadlock ở mọi tải.

### 2. Môi trường

| Thành phần | Giá trị |
|---|---|
| Hệ thống | BeautyPals Laravel / PHP trong Docker Compose |
| MySQL | 8.0.46 |
| Storage engine | InnoDB |
| Ngày | 29/11/2026 |
| Công cụ | `tests/Load/S5CheckoutConcurrency.php`, `tests/Load/S5SameKeyConcurrency.php` |
| Dữ liệu | Seeder S5 chuyên biệt; các database MySQL test tách khỏi dữ liệu demo |
| SKU | `S5-RACE-SERUM-30ML` |
| Batch | `S5-RACE-LOT`, `qty_on_hand=5`, `qty_reserved=0` lúc bắt đầu |

### 3. Kịch bản A: 20 Customer, 20 idempotency_key khác nhau

**Thiết lập:** 20 giỏ hàng độc lập, mỗi giỏ 1 sản phẩm; 20 PHP worker trên 20 kết nối MySQL độc lập; barrier đồng bộ thời điểm gọi `CheckoutService::place()`.

| Chỉ số | Trước sửa | Sau sửa lần 1 | Sau cả hai bản sửa (final) |
|---|---:|---:|---:|
| Worker | 20 | 20 | 20 |
| Checkout thành công | 5 | 5 | 5 |
| Hết hàng (`InventoryException`) | 3 | 15 | 15 |
| Lỗi khác | 12 | 0 | 0 |
| Kết quả script | FAIL | PASS | **PASS** |
| Độ lệch bắt đầu | 1,01 ms | 1,59 ms | 1,56 ms |
| Orders / Vendor Orders / Payments | 5 / 5 / 5 | 5 / 5 / 5 | 5 / 5 / 5 |
| Allocation held / số lượng held | 5 / 5 | 5 / 5 | 5 / 5 |
| Reserve movements / tổng lượng | 5 / -5 | 5 / -5 | 5 / -5 |
| `qty_on_hand` / `qty_reserved` | 5 / 5 | 5 / 5 | 5 / 5 |
| Oversell quan sát được | 0 | 0 | 0 |

**Nguyên nhân lỗi quan sát trước sửa:** 12 worker gặp `Illuminate\Database\QueryException`, SQLSTATE `40001`, mã MySQL `1213` (*deadlock*), khi chạy `INSERT INTO orders`. Truy vấn `SELECT ... FOR UPDATE` trên `orders.idempotency_key` chưa tồn tại có khả năng góp phần tạo gap lock; chưa thu thập đồ thị deadlock InnoDB nên đây là **giả thuyết nguyên nhân cơ chế**, không phải kết luận tuyệt đối.

**Thay đổi:** Bỏ `->lockForUpdate()` ở bước truy vấn `orders.idempotency_key` *bên trong transaction*. Giữ nguyên khóa `Cart`, `CartItem`, `Batch`; unique constraint `uq_orders_idempotency` vẫn áp dụng.

**Bằng chứng gốc trong máy chạy Docker:**

- Trước sửa: `storage/app/s5-concurrency/20261129-073019-418e66/report.json`
- Sau sửa lần 1: `storage/app/s5-concurrency/20261129-074247-aec050/report.json`
- Chạy cuối sau cả hai bản sửa: `storage/app/s5-concurrency/20261129-075422-867f5b/report.json`

### 4. Kịch bản B: 10 request cùng Customer, cùng idempotency_key

**Thiết lập:** 10 PHP worker, 10 kết nối MySQL, chung Customer và một `idempotency_key`; mỗi request gọi `CheckoutService::place()`.

| Chỉ số | Trước sửa thứ hai | Sau sửa thứ hai |
|---|---:|---:|
| Số worker | 10 | 10 |
| Request trả thành công | 1 | **10** |
| Request lỗi | 9 | **0** |
| Số Order ID khác nhau | 1 | **1** |
| Orders / Payments / Vendor Orders | 1 / 1 / 1 | 1 / 1 / 1 |
| Allocations held / tổng lượng held | 1 / 1 | 1 / 1 |
| `qty_on_hand` / `qty_reserved` | 5 / 1 | 5 / 1 |
| Customer cart items cuối cùng | 0 | 0 |
| Kết quả script | FAIL | **PASS** |
| Độ lệch bắt đầu | 3,90 ms | 5,33 ms |

**Lỗi trước sửa:** 9 worker gặp `Illuminate\Validation\ValidationException: Giỏ hàng của bạn đang trống.` sau khi worker đầu tiên tạo Order thành công và xóa các CartItem. Điều này cho thấy vấn đề ở thứ tự đồng bộ hóa và kiểm tra lại Order đã tồn tại.

**Thay đổi:** Chuyển bước khóa `Cart` bằng `lockForUpdate()` lên đầu transaction, **trước** bước kiểm tra lại Order bằng `idempotency_key`. Khi giành được khóa Cart, worker kiểm tra lại Order đã được commit và trả về cùng Order nếu key thuộc cùng Customer. Giữ nguyên unique constraint trên `orders.idempotency_key`.

**Bằng chứng gốc trong máy chạy Docker:**

- Trước sửa thứ hai: `storage/app/s5-same-key/20261129-074618-86b8c9/report.json`
- Sau sửa thứ hai: `storage/app/s5-same-key/20261129-075134-35e929/report.json`

### 5. Kiểm tra hồi quy đã thực hiện

- Sau bản sửa đầu tiên: `CheckoutAndFefoTest` — **5 passed, 72 assertions**.
- Laravel Pint cho `CheckoutService.php` — PASS.
- `git diff` của bản sửa đầu tiên: chỉ xóa một `->lockForUpdate()`.
- Kịch bản B sau sửa thứ hai — PASS; kịch bản A sau cả hai bản sửa — PASS.

**Cần hoàn tất trước khi merge:** Chạy `php artisan test` toàn bộ suite, Laravel Pint với toàn bộ file thay đổi, và kiểm tra `git diff --check` trên chính nhánh cuối cùng. Chưa có log chạy toàn suite sau cả hai bản sửa trong bằng chứng đã cung cấp.

### 6. Tiêu chí nghiệm thu / kết luận

- **Đạt:** Không có oversell trong các kịch bản đã chạy; dữ liệu tổng hợp `orders`, `payments`, `allocations`, `stock_movements` và `batches` phù hợp với số lượng đơn được tạo.
- **Đạt:** Lần chạy 20 khách cuối: 5 thành công, 15 hết hàng nghiệp vụ, 0 lỗi khác.
- **Đạt:** Lần chạy 10 request cùng key: 10 request trả thành công, 1 Order ID duy nhất, chỉ giữ kho 1 lần.
- **Chưa xác minh:** HTTP throughput/latency qua Nginx, tải duy trì theo thời gian, deadlock graph và toàn bộ suite sau sửa cuối.

### 7. Lưu ý giao nộp

Các `report.json` nằm trong `storage/app`, có thể thuộc thư mục bị `.gitignore`. Để người review xem được bằng chứng, sao chép **bản report đã được kiểm tra không chứa dữ liệu nhạy cảm** vào `docs/evidence/s5/` hoặc đính kèm kết quả console trong PR. Không đưa file `.env`, mật khẩu, token thật, thông tin cá nhân hoặc database dump vào commit.

**Bug liên quan:** Xem `docs/SPRINT_5_M3_BUG_LOG.md`.
