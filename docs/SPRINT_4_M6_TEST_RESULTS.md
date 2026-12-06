# S4-12 và S4-13 · Kết quả kiểm thử local

## Xác minh sau khi S4-08 vào main · 06/12/2026

S4-08 đã vào `main` qua PR #10 (`9090ee5`). Nhánh S4 local tích hợp `main` tại `ab5d930` bằng merge commit `5c3b5de`. Lượt chạy dùng commit đó cùng bản chỉnh assertion ngày kỳ trong working tree. Ca đối soát thật đạt với net Vendor A là 669.000 ₫ và Vendor B là 170.000 ₫. Ca cũng xác nhận chạy lại cùng kỳ không ghi trùng và Admin đánh dấu đã chi trả thành công.

Bốn bộ liên quan đạt **54 ca, 417 assertions**, gồm cả 3 ca trong `SettlementAndAdminTest`. Pint đạt cho file test thay đổi. Toàn bộ PHPUnit và CI MySQL trên bản tích hợp chưa được chạy lại trong lượt xác minh này.

```bash
docker compose exec -T -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= app php artisan test --no-ansi --filter='SettlementAndAdminTest|AdminMonitoringAndSettlementTest|SettlementServiceTest|OrderStatusServiceTest'
docker compose exec -T app ./vendor/bin/pint --test tests/Feature/SettlementAndAdminTest.php
```

## Kết quả trước khi tích hợp · 24/11/2026

| Thông tin | Giá trị |
| --- | --- |
| Ngày chạy | 24/11/2026 |
| Nhánh local | `feat/s4-12-s4-13-m6` |
| Commit mã đã kiểm thử | `372de5cae6e426d5a066457bd835c727fe0e2eb0` |
| Commit gốc | `origin/main` tại `f3b0f8c` |
| Môi trường | Docker Compose, service `app`, PHP 8.4.27, SQLite `:memory:`, `DB_URL` trống |

## PHPUnit và Pint

| Lượt chạy | Kết quả | Assertions |
| --- | --- | ---: |
| `SettlementAndAdminTest` | 2 đạt, 1 bỏ qua vì chưa có S4-08 | 49 |
| 8 bộ liên quan | 106 đạt | 636 |
| Toàn bộ PHPUnit | 214 đạt, 1 bỏ qua vì chưa có S4-08. Exit 0. | 1.367 |
| Pint | 1 file PHP thay đổi đạt | — |

Các lượt PHPUnit dùng cùng mã nguồn. Nhóm 8 bộ liên quan chạy trong working tree trước commit gồm đúng nội dung PHP đã được đưa vào commit nêu trên. Lượt toàn bộ PHPUnit và lượt S4-12 chạy lại sau khi commit.

```bash
docker compose exec -T -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= app php artisan test --filter=SettlementAndAdminTest --no-ansi
docker compose exec -T -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= app php artisan test --no-ansi --filter='AdminMonitoringAndSettlementTest|OrderStatusServiceTest|AuthorizationTest|VendorRegistrationTest|VendorStatusTest|IngredientSearchTest|Uc04ProductSearchTest|PaymentServiceTest'
docker compose exec -T -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= app php artisan test --no-ansi
docker compose exec -T app ./vendor/bin/pint --test tests/Feature/SettlementAndAdminTest.php
```

## Kiểm tra phòng thủ bổ sung

```powershell
curl.exe -sS -o NUL -w 'GET /login %{http_code}\n' http://localhost:8081/login
curl.exe -sS -o NUL -w 'POST /login %{http_code}\n' -X POST http://localhost:8081/login
curl.exe -sS -o NUL -w 'POST /customer/checkout %{http_code}\n' -X POST http://localhost:8081/customer/checkout
curl.exe -sS -o NUL -w 'POST /admin/settlements/generate %{http_code}\n' -X POST http://localhost:8081/admin/settlements/generate
```

GET `/login` trả 200. Các POST không gửi token trả 419 qua Nginx local. Các request dùng phiên chưa đăng nhập.

Hai ca rà soát có fixture riêng được chạy trong file kiểm thử tạm và không nằm trong số liệu toàn bộ PHPUnit. Lệnh của lượt này là `docker compose exec -T -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= app php artisan test .testing-local/M6SecurityChecksTest.php --no-ansi`. Kết quả gồm 1 đạt, 1 lỗi và 7 assertions. Ca đạt xác nhận tệp văn bản bị từ chối mà không tạo sản phẩm hay tệp trên disk giả lập, còn PNG hợp lệ được lưu. Ca lỗi xác nhận tìm sản phẩm có dữ liệu mẫu trả 500 trên SQLite. [Bảng rà soát](SPRINT_4_M6_SECURITY_REVIEW.md) · [Nháp issue](SPRINT_4_M6_ISSUE_ADMIN_PRODUCT_SEARCH_SQLITE.md).

## Đối soát chờ S4-08

Lần fetch cuối vẫn thấy `origin/main` tại `f3b0f8c`, chưa có `app/Services/SettlementService.php`. Commit S4-08 `430e605` nằm trên `origin/codex/s4-08-s4-09` (`57b4cbd)). Trang chọn chạy ca thật sau khi S4-08 merge vào `main`. Fixture trong [SettlementAndAdminTest](../tests/Feature/SettlementAndAdminTest.php#L90) dựa trên API và migration của `430e605`.

| Vendor | Gross (₫) | Commission (₫) | Net (₫) |
| --- | ---: | ---: | ---: |
| A · hai đơn | 450.000 + 300.000 = 750.000 | 45.000 + 36.000 = 81.000 | 669.000 |
| B · một đơn | 200.000 | 30.000 | 170.000 |

Ca này kiểm tra hai biên của kỳ 01–15/11, loại đơn chưa completed và đơn hoàn tất ngoài kỳ, xác minh dòng đối soát và audit khi chạy lại, rồi đánh dấu chi trả qua route Admin. Sau khi cập nhật nhánh từ `main`, chạy lại ca này và toàn bộ suite. Kiểm tra cả `AdminMonitoringAndSettlementTest::test_admin_and_vendor_settlement_views_enforce_policy_and_handle_missing_service_safely`, vì bản trên `f3b0f8c` kỳ vọng thông báo lỗi khi service vắng mặt trước khi gắn stub. CI MySQL 8.0 còn chờ xác minh.
