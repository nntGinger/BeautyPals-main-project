# Biên bản nghiệm thu số liệu hoa hồng và đối soát vendor

**BeautyPals · Nhóm 8 · IS207.R11 · S5-11**  
**Ngày lập** 29/11/2026 (giờ Việt Nam)  
**Người thực hiện** Codex, hỗ trợ Nhóm 8 lập và chạy đối chiếu. Người duyệt nghiệp vụ của nhóm chưa ký.

## Mục đích và phạm vi

Đối chiếu hoa hồng từng dòng hàng, khoản phải trả cho từng vendor và tổng một kỳ bằng VND nguyên. Dung sai cho mỗi chỉ tiêu tiền là **0 đồng**. Đối với hành vi từ chối, mã lỗi và lý do từ chối là tiêu chí nghiệm thu. Số tiền phải trả trong biên bản là số ghi nhận trên bảng đối soát.

Đối tượng nghiệm thu là `CommissionService` và `SettlementService` tại commit `57b4cbdf3b969685b670d151066c24d311b9a840` của nhánh `codex/s4-08-s4-09`. Đã fetch GitHub và chạy `git pull --ff-only origin codex/s4-08-s4-09`, kết quả `Already up to date.`. Sau fetch, nhánh mặc định `origin/main` ở `f3b0f8c` thiếu `app/Services/SettlementService.php`. Kết luận áp dụng cho commit nêu trên. [Phiên bản mã nguồn](https://github.com/nntGinger/BeautyPals-main-project/tree/57b4cbdf3b969685b670d151066c24d311b9a840)

## Quy tắc trên phiên bản nghiệm thu

Các đường dẫn và số dòng dưới đây tính từ gốc repo tại commit đã ghi. Bảng kết quả bên dưới xác định quy tắc nào đã được đo trong S5-11.

| Hạng mục | Hành vi đọc được từ mã | Bằng chứng `file:dòng` |
|---|---|---|
| Cơ sở tính | Giỏ hàng lấy giá SKU × số lượng rồi cộng subtotal theo vendor. API hoa hồng nhận trực tiếp một `lineTotal` nguyên VND. API này không có tham số vận chuyển hay giảm giá. Seeder minh họa giá trị hàng trước giảm và tách riêng hai khoản đó. Việc truyền giá trị từ checkout cần nhóm xác nhận trên nhánh tích hợp. | `app/Services/CartService.php:200-203,221-228` · `app/Services/CommissionService.php:23-39` · `database/seeders/OrderDemoSeeder.php:83-87,101-105,114-118` |
| Chọn tỷ lệ | Xét danh mục trực tiếp rồi lần lượt lên tối đa 10 cấp cha. Khi chưa có rule phù hợp mới tìm rule mặc định có `category_id = NULL`. Trong mỗi phạm vi, chọn rule đang hoạt động, có hiệu lực vào hoặc trước ngày tính, ưu tiên ngày hiệu lực gần nhất. | `app/Services/CommissionService.php:18,39-41,50-85,124-128,136-140` |
| Kiểm tra tỷ lệ và lỗi | Tỷ lệ có hai chữ số thập phân. Model kiểm tra lúc lưu và service kiểm tra lại sau khi đọc. Hai đầu 0% và 100% hợp lệ. Rate ngoài khoảng phát sinh `InvalidCommissionRateException`. Khi cần fallback mà thiếu rule, service phát sinh `DefaultCommissionRuleNotFoundException` kèm ngày. | `app/Models/CommissionRule.php:25,33-43` · `app/Services/CommissionService.php:79-98` · `database/migrations/2026_01_01_000005_create_commissions_and_settlements_tables.php:17,23` |
| Làm tròn | Với dòng tiền hàng không âm, hoa hồng = làm tròn half-up đến 1 đồng trên **từng dòng**. Service nhân số nguyên theo phần trăm với hai chữ số thập phân rồi dùng `intdiv`. Tiền vendor trên dòng = tiền hàng − hoa hồng đã làm tròn. | `app/Services/CommissionService.php:100-115` · `app/Services/CommissionResult.php:12-19` |
| Đơn cha, đơn con và số ghi sổ | Một cặp (Order, vendor) có tối đa một VendorOrder. OrderItem lưu đơn giá, số lượng, line_total, rate và hoa hồng. VendorOrder lưu riêng subtotal, shipping_fee, discount, total và commission_amount. | `database/migrations/2026_01_01_000004_create_orders_and_checkout_tables.php:73-81,90,98-106` |
| Điều kiện vào kỳ | Theo `VendorOrder.status = completed` và `completed_at` từ đầu ngày mở đến hết ngày đóng kỳ, tính cả hai đầu. Có thể lọc theo vendor. Truy vấn chọn theo đơn con, không lọc riêng trạng thái đơn cha hoặc thanh toán. Đơn con cancelled, rejected và các trạng thái khác completed đều bị loại. | `app/Services/SettlementService.php:17-26` · `app/Enums/OrderStatus.php:7-14` |
| Cộng sổ và chi trả | Mỗi dòng đối soát lấy gross từ subtotal của VendorOrder, hoa hồng từ commission_amount đã ghi, net = gross − hoa hồng. Theo từng vendor, tổng tiền phải trả = `MAX(0, SUM(gross) − SUM(commission))`, ghi vào cả net_payable và net_payout. Phí vận chuyển và giảm giá ghi riêng không tham gia phép cộng này. `markPaid` chuyển pending sang paid, lưu thời điểm và ghi audit. | `app/Services/SettlementService.php:64-81,97-109` · `database/migrations/2026_01_01_000007_add_net_payable_to_settlements_table.php:13-18` |
| Chống đối soát trùng | Transaction khóa vendor và đơn, bỏ qua VendorOrder đã có settlement line. Kỳ pending có thể nhận đơn mới, kỳ paid được bỏ qua. Khóa duy nhất trên (vendor, ngày đầu, ngày cuối) và trên vendor_order_id của dòng chặn việc ghi trùng ở DB, kể cả kỳ chồng lấn. | `app/Services/SettlementService.php:22-41,48-64,91-94` · `database/migrations/2026_01_01_000005_create_commissions_and_settlements_tables.php:42,49` |
| Trả hàng và điều chỉnh | ReturnRequest có quan hệ riêng với VendorOrder. `generate` không đọc yêu cầu trả hàng, refund_total, refund dòng hay adjustment khi tính tiền. Nếu đơn con vẫn completed và thỏa các điều kiện còn lại, yêu cầu trả hàng riêng không tự loại đơn khỏi kỳ. Đây là quan sát từ mã. | `app/Models/VendorOrder.php:73-75` · `database/migrations/2026_01_01_000006_create_extended_features_tables.php:49-55` · `database/migrations/2026_01_01_000005_create_commissions_and_settlements_tables.php:34-36,52` · `app/Services/SettlementService.php:23-26,64-81` |
| Phân quyền và rule mẫu | Policy cho admin tạo kỳ và đánh dấu đã trả. Vendor đã duyệt được xem đối soát của mình. Seeder có default 10% và các rule theo danh mục. Bộ S5-11 dùng rate tổng hợp riêng để dễ nhận biết nguồn rate. | `app/Policies/SettlementPolicy.php:10-27` · `database/seeders/CommissionRuleSeeder.php:22-28,39-43,55-61` |

## Phương pháp và nguồn dữ liệu

1. Tạo bộ đầu vào S5-11 mới, dùng chung danh mục, rate, ngày, giá, số lượng và trạng thái cho hai phép đo. Tỷ lệ trong bài thử có hiệu lực từ 01/10/2026, ngày tính hoa hồng là 01/11/2026. Kỳ mẫu từ 01/11 đến hết 07/11/2026.
2. [Bảng tính tay Excel](S5-11_bang_tinh_tay.xlsx) chọn rule từ đầu vào và tính tiền mỗi dòng theo `ROUND(đơn_giá × số_lượng × tỷ_lệ, 0)` với tỷ lệ biểu diễn theo phần trăm. Cộng các kết quả đã làm tròn theo vendor và kỳ. Hai dòng 8.004 đồng ở mức 12,5% phân biệt được làm tròn từng dòng với làm tròn sau khi cộng.
3. [Test đối chiếu S5-11](../../tests/Feature/FinancialReconciliationTest.php) dùng `RefreshDatabase`. PHPUnit chạy trong container PHP gắn đúng checkout vào `/var/www`. Laravel báo `8.4.27 testing sqlite :memory: configCached=0` khi kiểm tra kết nối. Test tạo dữ liệu riêng, gọi hai service, lấy kết quả trả về hoặc số đã ghi trong DB bộ nhớ. Cột hệ thống dùng các quan sát này. Nhánh hiện tại không có CheckoutService, nên ca nhiều vendor dùng quan hệ Order/VendorOrder do fixture tạo.
4. So từng chỉ tiêu theo chiều hệ thống trừ tay. Đối chiếu cả cấu trúc đơn, loại lỗi và thông điệp ở các ca có điều kiện hành vi. Chỉ kết luận PASS khi mọi chỉ tiêu của hàng khớp.

**Tư liệu S4-12.** Tại HEAD, thư mục `docs/` ban đầu chỉ có `UC04_ACCEPTANCE.md`. Tra tên file trong repo và lịch sử các nhánh đã fetch không thấy workbook S4-12 riêng. Đã tìm thấy ba VendorOrder tính tay trong chú thích của `40389ea:tests/Feature/SettlementAndAdminTest.php:86,102-106`; các phép kiểm tra tổng và chạy lại ở dòng 201–229. Bộ đầu vào và công thức kỳ này được lập riêng. [Test ba đơn trong lịch sử Git](https://github.com/nntGinger/BeautyPals-main-project/blob/40389ea/tests/Feature/SettlementAndAdminTest.php#L86-L229)

## Bảng đối chiếu

Đơn vị VND. Với CC01–CC06, mỗi cặp là **hoa hồng / phần vendor**. Với các ca ST có số tiền, mỗi bộ ba là **gross / hoa hồng / chi trả**. Dấu chấm phân cách hàng nghìn. Chênh lệch được ghi riêng theo đúng thứ tự chỉ tiêu. Các ca kiểm lỗi và đếm cấu trúc so sánh bằng loại lỗi hoặc số bản ghi.

| Mã ca | Đầu vào | Kết quả tay | Kết quả hệ thống | Chênh lệch | PASS/FAIL |
|---|---|---|---|---|---|
| CC01 | DIRECT, 12.003 × 2. Cha có rate 12,50% | DIRECT 7,25% · 1.740 / 22.266 | DIRECT 7,25% · 1.740 / 22.266 | 0 / 0 | PASS |
| CC02 | INHERIT, 8.004 × 1, lấy rate cha | PARENT 12,50% · 1.001 / 7.003 | PARENT 12,50% · 1.001 / 7.003 | 0 / 0 | PASS |
| CC03 | FALLBACK, 10.025 × 3, danh mục gốc thiếu rule | DEFAULT 4% · 1.203 / 28.872 | DEFAULT 4% · 1.203 / 28.872 | 0 / 0 | PASS |
| CC04 | Hai dòng độc lập, mỗi dòng 8.004 × 1 × 12,50% | Mỗi dòng 1.000,5 → 1.001. Tổng 2.002 / 14.006 | Mỗi dòng 1.001 / 7.003. Tổng 2.002 / 14.006 | 0 / 0, cả hai dòng khớp | PASS |
| CC05 | ZERO, 19.555 × 2 | 0% · 0 / 39.110 | ZERO 0% · 0 / 39.110 | 0 / 0 | PASS |
| CC06 | FULL, 23.456 × 1 | 100% · 23.456 / 0 | FULL 100% · 23.456 / 0 | 0 / 0 | PASS |
| CC07 | Rate −1,00%. Thử lưu, sau đó thử tính trên rule hỏng với 10.000 đồng | Cả hai bước từ chối vì rate ngoài khoảng | Cả hai bước trả `InvalidCommissionRateException`, nêu `[-1.00]` và `[0, 100]` | Khớp 2/2 hành vi | PASS |
| CC08 | Rate 100,01%. Cùng phép thử lưu và đọc rule hỏng với 10.000 đồng | Cả hai bước từ chối vì rate ngoài khoảng | Cả hai bước trả `InvalidCommissionRateException`, nêu `[100.01]` và `[0, 100]` | Khớp 2/2 hành vi | PASS |
| CC09 | FALLBACK, 10.000 đồng, tắt rule mặc định duy nhất | Báo lỗi thiếu rule mặc định có hiệu lực tại ngày tính | `DefaultCommissionRuleNotFoundException` kèm ngày 2026-11-01¹ | Khớp loại lỗi và lý do | PASS |
| ST01 | P1 tại 00:00:00 ngày 01/11, các vendor A, B, C | 1 Order cha, 3 VendorOrder, 3 vendor | 1 Order cha, 3 VendorOrder, 3 vendor | 0 / 0 / 0 bản ghi | PASS |
| ST01A | P1-A, dòng CC01 | 1 dòng · 24.006 / 1.740 / 22.266 | 1 dòng · 24.006 / 1.740 / 22.266 | 0 / 0 / 0 | PASS |
| ST01B | P1-B, dòng CC02 | 1 dòng · 8.004 / 1.001 / 7.003 | 1 dòng · 8.004 / 1.001 / 7.003 | 0 / 0 / 0 | PASS |
| ST01C | P1-C, dòng CC03 | 1 dòng · 30.075 / 1.203 / 28.872 | 1 dòng · 30.075 / 1.203 / 28.872 | 0 / 0 / 0 | PASS |
| ST02B | P6-B cancelled, 5.600 × 1, có completed_at trong kỳ | 0 dòng · 0 / 0 / 0 | 0 dòng · 0 / 0 / 0 | 0 / 0 / 0 | PASS |
| ST02C | P6-C rejected, 9.000 × 1, có completed_at trong kỳ | 0 dòng · 0 / 0 / 0 | 0 dòng · 0 / 0 / 0 | 0 / 0 / 0 | PASS |
| ST03A | A · P1-A, P2-A (hai dòng CC04), P5-A (15.025 × 1 × 4%, 23:59:59 ngày 07/11) | 55.039 / 4.343 / 50.696 | 55.039 / 4.343 / 50.696 | 0 / 0 / 0 | PASS |
| ST03B | B · P1-B, P3-B (CC05) | 47.114 / 1.001 / 46.113 | 47.114 / 1.001 / 46.113 | 0 / 0 / 0 | PASS |
| ST03C | C · P1-C, P4-C (CC06) | 53.531 / 24.659 / 28.872 | 53.531 / 24.659 / 28.872 | 0 / 0 / 0 | PASS |
| **ST04** | **Toàn kỳ 01–07/11, P1–P5 đủ điều kiện** | **5 cha, 7 đơn con, 3 vendor · 155.684 / 30.003 / 125.681** | **5 cha, 7 dòng đối soát, 3 vendor · 155.684 / 30.003 / 125.681** | **0 / 0 / 0** | **PASS** |
| ST05 | Gọi generate lần hai, giữ nguyên đầu vào | 0 dòng mới. Biến động tiền 0 / 0 / 0 | Trả về 0 kỳ, tăng 0 dòng, biến động tiền 0 / 0 / 0 | 0 / 0 / 0 | PASS |
| ST06 | P7-B completed, 7.700 × 1 lúc 00:00:00 ngày 08/11 | 0 dòng · 0 / 0 / 0 | 0 dòng · 0 / 0 / 0 | 0 / 0 / 0 | PASS |

¹ Thông báo thực tế ở CC09 là `No default commission rule found effective on or before 2026-11-01.` Ở CC07 và CC08, test thử chèn trực tiếp rule sai trong **DB test** sau khi model từ chối lưu để kiểm tra độc lập tầng tính toán.

Mỗi VendorOrder trong fixture có phí vận chuyển 1.200 đồng và giảm giá 300 đồng. Riêng P1-A có subtotal 24.006 và total 24.906 đồng. Số gross do đối soát ghi là 24.006 đồng. Ở ST03A/B/C, các giá trị `net_payable` đọc riêng từ DB lần lượt là 50.696, 46.113 và 28.872 đồng, đều khớp `net_payout`.

## Điểm cần xác nhận

- **Giá sau voucher và chủ thể chịu phí.** Ở commit nghiệm thu, nguồn đã chứng minh là giỏ hàng, dữ liệu lưu và tham số của hai service. Nhóm cần chốt loại voucher nào làm giảm cơ sở tính hoa hồng, bên nào chịu phí vận chuyển và đối chiếu thêm điểm truyền `lineTotal` trên nhánh checkout tích hợp.
- **Trả hàng sau khi chốt và điều chỉnh thủ công.** Cần thống nhất trạng thái nào làm giảm số phải trả, khoản giảm áp vào kỳ nào và xử lý thế nào nếu kỳ đã paid. Các cột refund/adjustment có trong schema. Chưa có tiêu chí chấp nhận số tiền thực nhận sau hoàn hàng hoặc bằng chứng chuyển tiền ngân hàng trong phạm vi S5-11.
- **Thiếu rule mặc định.** Code chỉ phát lỗi khi thực sự cần fallback. Nếu yêu cầu của nhóm là bắt buộc tồn tại default ngay cả khi đã khớp rule danh mục, cần xác nhận tiêu chí đó riêng.
- **Khóa đồng thời.** Chạy lại nối tiếp trên SQLite kiểm tra idempotence. Hiệu lực của khóa hàng khi hai tiến trình cùng ghi trên MySQL cần phép thử đồng thời riêng.

**Rủi ro số học.** Trên đường tính tiền của hai service tại commit này không thấy phép chia hay ép kiểu PHP float tường minh. Hoa hồng dùng BCMath, phép nhân nguyên và `intdiv`. Giá trị đặc biệt lớn có thể làm phép nhân ở `app/Services/CommissionService.php:106-108` vượt `PHP_INT_MAX` và chuyển sang float trước khi gọi `intdiv`. Các ca S5-11 dùng giá trị nằm trong miền số nguyên an toàn.
## Kiểm chứng và kết luận

**Nghiệm thu số liệu S5-11 đạt tại `57b4cbd`.** Cả 21 dòng đối chiếu đều PASS. Từng khoản tiền của từng vendor khớp đến đồng. Ba vendor có tổng gross **155.684 đồng**, hoa hồng **30.003 đồng**, số phải trả **125.681 đồng**. Chạy lại kỳ có 0 dòng mới. Không phát hiện sai lệch tài chính cần đề xuất diff. Nhóm cần duyệt các điểm về voucher, hoàn tiền và checkout đã nêu trước khi dùng kết quả cho luồng tích hợp.

| Lần chạy trên SQLite trong bộ nhớ | Đạt | Lỗi | Assertions |
|---|---:|---:|---:|
| Toàn bộ PHPUnit trước khi thêm test | 167 | 3 | 847 |
| Riêng FinancialReconciliationTest, bật xuất số liệu | 10 | 0 | 37 |
| Toàn bộ PHPUnit sau khi thêm test | 177 | 3 | 884 |

Cùng ba test lỗi trước và sau, gồm một ca quản lý thành phần ở `tests/Feature/Admin/IngredientManagementTest.php` và hai ca tìm kiếm ở `tests/Feature/IngredientSearchTest.php:21,32`. SQLite báo `ESCAPE expression must be a single character` khi thực thi truy vấn tìm thành phần ở `app/Models/Ingredient.php:31-33`. Kiến nghị theo dõi riêng lỗi tương thích SQL này. Pint kiểm tra file test mới đạt.

Container thực tế là `beautypals-main-project-app-1`, có bind mount trỏ tới repo nghiệm thu. Lệnh tái hiện lần lượt chạy toàn bộ suite và xuất bằng chứng S5-11 theo mã ca:

```sh
docker exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= beautypals-main-project-app-1 php artisan test --no-ansi
docker exec -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= -e S511_EVIDENCE=1 beautypals-main-project-app-1 php artisan test --filter=FinancialReconciliationTest --no-ansi
```

Workbook có 4 trang và 282 ô công thức. Đã mở bản sao bằng Microsoft Excel 16.0 và tính lại toàn bộ. Tổng kỳ và phép làm tròn hai dòng khớp các giá trị trong biên bản. Ở CC07/08, NEG và HIGH là tên hai tình huống rule trực tiếp bị hỏng. Test áp lần lượt hai rate sai lên danh mục FALLBACK trong các DB test độc lập.

Kết quả `git status --short --untracked-files=all` sau nghiệm thu:

```text
?? docs/reconciliation/S5-11_bang_tinh_tay.xlsx
?? docs/reconciliation/S5-11_bien_ban_nghiem_thu.md
?? tests/Feature/FinancialReconciliationTest.php
```

`git status --porcelain=v1 --untracked-files=all -- app/ database/ resources/ routes/` không xuất dòng nào.
