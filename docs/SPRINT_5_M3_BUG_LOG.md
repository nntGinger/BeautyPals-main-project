# BeautyPals — Sprint 5 / M3
## S5-09: Bug Log — Giỏ hàng & Đơn hàng

**Ngày:** 29/11/2026  
**Nhánh:** `feat/s5-07-mysql-concurrency`  
**Phạm vi sửa:** `app/Services/CheckoutService.php`; kiểm thử trong `tests/Load/`.

### S5-09-01 — Deadlock khi nhiều khách Checkout song song

| Trường | Nội dung |
|---|---|
| Mức độ | High |
| Luồng ảnh hưởng | 20 Customer / 20 giỏ độc lập / 20 `idempotency_key` khác nhau cùng mua một SKU tồn kho 5 |
| Môi trường | MySQL 8.0.46 / InnoDB; 20 PHP worker với kết nối độc lập |
| Hiện tượng | 5 Checkout thành công, 3 được báo hết hàng và **12 lỗi MySQL 1213 / SQLSTATE 40001** |
| Điểm lỗi quan sát | `INSERT INTO orders` |
| Nguyên nhân nghi ngờ | Truy vấn `orders.idempotency_key` chưa tồn tại dùng `SELECT ... FOR UPDATE` có thể tạo gap lock và góp phần gây deadlock khi có nhiều INSERT đồng thời |
| Cách sửa đã kiểm thử | Bỏ `->lockForUpdate()` ở truy vấn `existingInTx` trong CheckoutService, nhưng vẫn giữ các khóa Cart/CartItem/Batch và unique constraint của idempotency |
| Kết quả sau sửa | 5 thành công, 15 hết hàng, 0 lỗi hệ thống; không oversell trong lần chạy |
| Trạng thái | **Fix verified** trên kịch bản kiểm thử; cần review và merge |

**Minh chứng:**

- Trước sửa: `storage/app/s5-concurrency/20261129-073019-418e66/report.json`
- Sau sửa lần 1: `storage/app/s5-concurrency/20261129-074247-aec050/report.json`
- Chạy cuối sau cả hai bản sửa: `storage/app/s5-concurrency/20261129-075422-867f5b/report.json`

**Giới hạn chẩn đoán:** Log MySQL 1213 xác nhận deadlock xảy ra khi INSERT, nhưng chưa có `SHOW ENGINE INNODB STATUS` hay bản ghi đồ thị deadlock, do đó không nên khẳng định gap lock là nguyên nhân duy nhất.

### S5-09-02 — Same-key Checkout trả sai lỗi giỏ hàng trống

| Trường | Nội dung |
|---|---|
| Mức độ | High |
| Luồng ảnh hưởng | 10 request đồng thời của **cùng Customer và cùng `idempotency_key`** |
| Hiện tượng | 1 request thành công, 9 request trả `ValidationException: Giỏ hàng của bạn đang trống.` |
| Tác động | Request gửi lại không nhận được cùng Order như yêu cầu idempotency, dù database không tạo đơn trùng |
| Nguyên nhân | Kiểm tra Order trước khi giành khóa Cart; request thứ hai có thể sử dụng dữ liệu đọc cũ, sau đó thấy CartItem đã bị request thứ nhất xóa |
| Cách sửa đã kiểm thử | Khóa Cart bằng `lockForUpdate()` **trước** khi kiểm tra lại Order cùng `idempotency_key` trong transaction |
| Kết quả sau sửa | 10/10 request thành công, 1 Order ID duy nhất, 1 Order, 1 Payment, 1 allocation, `qty_reserved=1` |
| Trạng thái | **Fix verified** trên kịch bản kiểm thử; cần review và merge |

**Minh chứng:**

- Trước sửa: `storage/app/s5-same-key/20261129-074618-86b8c9/report.json`
- Sau sửa: `storage/app/s5-same-key/20261129-075134-35e929/report.json`

### Thay đổi code / chính sách bảo vệ

- File production sửa duy nhất: `app/Services/CheckoutService.php`.
- Không bỏ khóa tồn kho trong `ReservationService`.
- Không xóa hoặc thay đổi unique constraint `uq_orders_idempotency`.
- Sử dụng database test độc lập cho mỗi lần chạy; **không** dùng `migrate:fresh` trên database demo.
- Kết luận áp dụng cho các kịch bản đã chạy, không thay thế bài HTTP load test toàn hệ thống.

### Checklist trước khi tạo Pull Request

- [ ] Chạy toàn bộ `php artisan test` trên code cuối.
- [ ] `./vendor/bin/pint --test` trên tất cả các file PHP mới/sửa.
- [ ] `git diff --check` và xem `git status --short`.
- [ ] Kiểm tra không commit `S3-07-08.patch`, `.env`, dữ liệu cá nhân hoặc file dump.
- [ ] Bảo đảm file `S5ConcurrencySeeder.php` và `S5IdempotencySeeder.php` có cơ chế từ chối chạy nhầm DB.
- [ ] Đưa bằng chứng JSON đã làm sạch vào PR (nếu nhóm yêu cầu).
- [ ] Tạo PR và chờ CI MySQL/Pint pass trước khi đề xuất merge.
