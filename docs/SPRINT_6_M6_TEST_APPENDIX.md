# Sprint 6 · Phụ lục kiểm thử của Trang (M6)

Dự án BeautyPals · IS207 · Tổng hợp ngày 12/12/2026 từ hồ sơ A-06/A-07, bản tổng hợp S5-17 tại `f26c1cd` và trạng thái `main` tại `cb9a676`.

## Mốc chính · 92 tests

**Ngày 06/11/2026, lượt kiểm thử mở rộng trạng thái sản phẩm ghi nhận 92 tests, 1.061 assertions, PASS, exit code 0.** Lượt chạy dùng Docker Compose, PHP 8.4.27, PHPUnit 12.5.39 và MySQL 8.0.46. Bootstrap xác nhận kết nối vào DB test `beautypals_test` và tài khoản test không có quyền đọc DB phát triển.

```powershell
docker compose exec -T app php vendor/bin/phpunit --configuration phpunit.local.xml --colors=never tests .testing-local/ProductAccessTest.php .testing-local/ProductManagementTest.php .testing-local/ProductImageTest.php .testing-local/ProductLifecycleTest.php .testing-local/ProductModerationTest.php
```

Lệnh chạy các test trong `tests/` tại thời điểm đó và năm tệp kiểm thử local về quyền truy cập, quản lý sản phẩm, ảnh, vòng đời và xét duyệt. Ma trận `STATE-01` đến `STATE-10` ghi nhận các ca chuyển trạng thái, phân quyền, validation, rollback audit, lọc và phân trang. Hai thử nghiệm đồng thời bằng CLI (gửi duyệt song song và duyệt đối đầu từ chối) cùng kiểm tra giao diện Admin là bằng chứng bổ sung ngoài tổng PHPUnit.

Nguồn cùng thư mục dự án IS207 là `test-cases.md`, mục **Mở rộng hoàn thiện trạng thái sản phẩm — 06/11/2026**, và `progress.md`, mục **Hoàn thiện các trạng thái sản phẩm còn thiếu**. Kết quả trên được trích từ hai bản ghi này. Chưa tìm thấy stdout gốc hoặc ảnh chụp trạng thái mã đủ để gắn lượt chạy 92 ca với một commit xác định. Cấu hình và năm tệp local trong lệnh thuộc bộ kiểm thử tại thời điểm đó, nên bản clone thông thường chưa có đủ đầu vào để tái lập chính xác lượt chạy. Kết quả B7–B9, seed đầy đủ và kiểm tra CSRF qua HTTP có hồ sơ ở các lượt sau.

## Các lượt kiểm thử liên quan

| Mốc | Phiên bản, môi trường và phạm vi | Kết quả theo nguồn |
| --- | --- | --- |
| A-06 trước bổ sung xét duyệt, 06/11/2026 | `test-cases.md`, mục **Nghiệm thu B6 gửi duyệt và xóa**. MySQL 8.0.46, suite nền và bốn tệp `Product*` local. | 82 tests, 833 assertions, PASS |
| B8/B9, 06/11/2026 | `test-results.md`, mục **Kết quả nghiệm thu B8/B9**. MySQL 8.0.46, working tree A-06/A-07 có thay đổi chưa commit trên nền `0fc611b`, thêm kiểm thử seed, ingredient và nghiệm thu B9. | 107 tests, 1.270 assertions, PASS. Kiểm tra HTTP riêng có 38 checks. |
| S3-15/S3-16, 25/11/2026 | Docker, SQLite `:memory:`, riêng `CheckoutAndFefoTest` tại `1403b07`. [Bug Log S3](SPRINT_3_M6_BUG_LOG.md) · [Ảnh kết quả](images/Ket-qua-chay-S3-16.jpg) | 6 tests, 134 assertions, PASS |
| S4 sau tích hợp, 06/12/2026 | Docker, SQLite `:memory:`, bốn bộ liên quan đến đối soát và vòng đời đơn, sau đó toàn bộ PHPUnit tại `641aca2`. Hồ sơ nằm ở `ffbece8:docs/SPRINT_4_M6_TEST_RESULTS.md`. | 54 tests, 417 assertions ở bốn bộ. Toàn suite 305 tests, 2.187 assertions. |
| Tiền UAT | MySQL 8.0, bảy bộ lõi và lượt toàn suite được ghi trong báo cáo UAT tại `8cb85e1`. Báo cáo ghi đây là lượt trước `BackendLogicFixesTest`. [Báo cáo UAT](UAT_REPORT.md) | 108 tests lõi, 577 assertions. Toàn suite 302 tests, 2.095 assertions. |
| S5-17, 09/12/2026 | Toàn bộ PHPUnit trên `main` `8cb85e1`, Docker PHP 8.4, SQLite `:memory:`. Nguồn `f26c1cd:docs/SPRINT_5_M6_TEST_BUG_AI_LOG.md`, mục 1. | 309 tests, 2.152 assertions, 0 failed. Pint 217/217 file là lượt kiểm tra riêng. |
| Hiện trạng, 12/12/2026 | Chạy lại toàn bộ PHPUnit trên `main` `cb9a676`, PHP 8.5.12, PHPUnit 12.5.39, SQLite `:memory:`. [Kiểm chứng bàn giao](../README.md#kiểm-chứng-bàn-giao-sprint-6) | 343 tests, 2.812 assertions, PASS, exit code 0. |
| Kiểm thử đồng thời S5-07 | Hai kịch bản CLI trên MySQL 8.0.46. [Báo cáo đồng thời](SPRINT_5_M3_CONCURRENCY_REPORT.md) | 20 worker tranh tồn: 5 đơn thành công, 15 hết hàng, không bán vượt tồn. 10 worker cùng key nhận cùng một Order ID. |
| Đối soát S5-11 | Đối chiếu bộ test với bảng tính tay cho các ca hoa hồng và đối soát. [Biên bản S5-11](reconciliation/S5-11_bien_ban_nghiem_thu.md) | Sai số ghi nhận 0 ₫. |
| UAT | 58 kịch bản chấp nhận người dùng cho các vai trò, gồm các hình thức kiểm chứng tự động, CLI và giao diện. [Checklist](UAT_CHECKLIST.md) · [Báo cáo](UAT_REPORT.md) | Dẫn chiếu hồ sơ UAT hiện trạng. |

Đọc mỗi kết quả cùng lệnh, phiên bản và phạm vi của lượt chạy. Số ca, số assertions, số worker, số kịch bản UAT và số file Pint đo các đối tượng khác nhau.

## Bug Log

Trạng thái dưới đây lấy từ hồ sơ lịch sử tại bản nền bàn giao. Các mã `DEF-*` theo [báo cáo UAT](UAT_REPORT.md) của `8cb85e1` và bản tổng hợp S5-17 `f26c1cd`.

| Mã | Lỗi và luồng ảnh hưởng | Bản sửa và bằng chứng hồi quy | Trạng thái ghi nhận |
| --- | --- | --- | --- |
| S3-16-BUG-01 | Trang chi tiết đơn Customer trả 500 do kiểu tham số tải lịch sử trạng thái. | `006a8e9` đổi kiểu tham số sang `HasMany`. `CheckoutAndFefoTest` đạt 6 ca. [Bug Log S3](SPRINT_3_M6_BUG_LOG.md) | Đã sửa, đã kiểm chứng. |
| S4-13 · Tìm sản phẩm Admin | Tìm kiếm trả 500 trên SQLite do ký tự escape trong `LIKE`. | Tái hiện trên SQLite trong `ffbece8:docs/SPRINT_4_M6_ISSUE_ADMIN_PRODUCT_SEARCH_SQLITE.md`. | Có bằng chứng tái hiện. Hồ sơ S4 chưa xác nhận bản sửa hoặc kết quả MySQL. |
| S5-06-BUG-01 | Xuất kho vẫn có thể trừ tồn từ lô đã hết hạn hoặc bị cách ly sau khi giữ chỗ. | `06a7dea` kiểm tra lại lô dưới khóa trước khi xuất. `CatalogAndBatchTest` kiểm tra các trạng thái lô. [Hồ sơ M2](SPRINT_5_M2_CATALOG_INVENTORY.md) | Đã sửa, đã kiểm chứng theo S5-17. |
| S5-09-01 | Checkout tranh tồn có thể gặp deadlock. | `7d1599d` đổi thứ tự lấy khóa. `S5CheckoutConcurrency.php` ghi nhận 5 giao dịch thành công, 15 hết hàng, không lỗi DB. [Bug Log M3](SPRINT_5_M3_BUG_LOG.md) | Đã sửa, đã kiểm chứng. |
| S5-09-02 | Checkout cùng `idempotency_key` có thể báo giỏ rỗng sau lượt đặt đầu tiên. | `7d1599d` kiểm tra lại Order sau khi khóa Cart. `S5SameKeyConcurrency.php` ghi nhận 10/10 worker nhận cùng Order ID. [Bug Log M3](SPRINT_5_M3_BUG_LOG.md) | Đã sửa, đã kiểm chứng. |
| DEF-01–DEF-03 | Thiếu storefront, quản lý địa chỉ Customer và form nhập lô Vendor. | `ab5d930` bổ sung màn hình và luồng tương ứng. `StorefrontAndOperationsPolishTest`. | Đã sửa, đã kiểm chứng theo S5-17. |
| DEF-04 | Tự hoàn tất đơn khi còn yêu cầu trả hàng mở hoặc đối soát thiếu khấu trừ hoàn tiền. | `ab5d930`. `BackendLogicFixesTest`, `SettlementServiceTest`. | Đã sửa, đã kiểm chứng theo S5-17. |
| DEF-05 | Thiếu trang lỗi, còn nhãn sprint trên giao diện hoặc scheduler dùng sai múi giờ. | `ab5d930`. `StorefrontAndOperationsPolishTest`, `schedule:list`. | Đã sửa, đã kiểm chứng theo S5-17. |
| DEF-06 | Lệch chuẩn định dạng PHP. | `c7dbeee`. Lượt Pint S5-17 ghi 217/217 file đạt. | Đã sửa, đã kiểm chứng theo S5-17. |
| DEF-07 | SQL thiếu cập nhật và có cú pháp MySQL không hợp lệ. | `c7dbeee`, `a1ae4d1`. Hồ sơ S5-18 ghi import 35 bảng thành công. | Có bằng chứng import lịch sử. Kiểm tra tương đương migrations thuộc hạng mục schema Sprint 6. |
| DEF-08–DEF-11 | Lỗi giao diện footer hoặc phân trang, thiếu đường dẫn mở gian hàng, lỗi validation lặp và thiếu badge. | `95c1c6a`. Hồ sơ S5-17 dẫn `StorefrontAndOperationsPolishTest`. | Đã sửa theo hồ sơ. Mức bao phủ của test phụ thuộc từng lỗi. |
| DEF-12 | Audit thay đổi trạng thái Vendor ghi sai giá trị cũ. | `a1ae4d1` lấy dữ liệu cũ trước khi cập nhật dưới khóa. `BackendLogicFixesTest`, `VendorStatusTest`. | Đã sửa, đã kiểm chứng theo S5-17. |
| DEF-13 | Xử lý ngày trả hàng và ngày tính hoa hồng lệch múi giờ hoặc kiểu ngày. | `a1ae4d1`. `ReturnRequestServiceTest`, `CommissionServiceTest`. | Đã sửa, đã kiểm chứng theo S5-17. |
| DEF-14 | Điều kiện hoàn tất và hủy đơn, đồng bộ COD và giới hạn đăng nhập chưa đầy đủ. | `a1ae4d1`. Hồ sơ S5-17 dẫn `BackendLogicFixesTest` cho hồi quy vòng đời đơn. | Đã sửa theo hồ sơ. |
| DEF-15 | Setup có thể ghi đè `APP_KEY`, thiếu seed và liên kết storage. Nginx thiếu cấu hình header. | `0167166`. Hồ sơ S5-17 ghi kiểm chứng `nginx -t` và `setup.bat`. | Có bằng chứng kiểm chứng lịch sử. |

## AI Development Log · Trang (M6)

| Công việc | AI hỗ trợ | Phần Trang rà soát hoặc xác nhận | Bằng chứng và trạng thái |
| --- | --- | --- | --- |
| A-06/A-07 · Catalog, SKU, ảnh và thành phần | Đối chiếu từ điển dữ liệu với migrations, gợi ý ca kiểm thử và rà form, validation. | Hồ sơ ghi người triển khai chốt danh sách INCI và xác nhận đã kiểm tra giao diện sau khi sửa phân trang và menu. | `progress.md`, `test-cases.md` và `test-results.md` ở thư mục IS207. Chưa có ảnh cho lượt giao diện được xác nhận trong `test-cases.md`. |
| S3-15/S3-16 · Checkout, FEFO, Bug Log | Codex đọc bảng phân công, đối chiếu test và diff sửa lỗi, chạy lại nhóm checkout trong Docker và soạn log. | Hồ sơ có test và ảnh bàn giao của Trang. Lượt chạy đối chiếu được log ghi là do Codex thực hiện. | Commit `98cf215`, `1403b07` và [AI Development Log S3](SPRINT_3_M6_AI_DEVELOPMENT_LOG.md). |
| S4-12/S4-13 · Đối soát và rà bảo mật | Hỗ trợ dựng fixture tính tay, rà phạm vi ca và tổng hợp kết quả HTTP/SQLite. | Hồ sơ S5-17 ghi Trang đối chiếu ba đơn tính tay và rà lỗi tìm kiếm SQLite. | `ffbece8:docs/SPRINT_4_M6_TEST_RESULTS.md` ghi lệnh và kết quả. Chưa có xác nhận riêng về người thực hiện từng bước. |
| S5-16 · Báo cáo Word | Hỗ trợ tạo cấu trúc báo cáo và điền nội dung của M6. | Hồ sơ S5-17 ghi kết quả đã được rà, gồm phần chờ ghép nội dung của nhóm. | `progress.md` và hồ sơ S5-17. Chưa có xác nhận riêng về từng thay đổi trong Word. |
| S5-17 · Phụ lục kiểm thử và nhật ký | Tổng hợp kết quả PHPUnit, Bug Log và nguồn liên quan. | Hồ sơ S5-17 ghi đã đối chiếu với báo cáo UAT, đồng thời và đối soát. | `f26c1cd:docs/SPRINT_5_M6_TEST_BUG_AI_LOG.md`. Chưa có xác nhận riêng về người thực hiện từng bước. |
| S5-18 · README và schema | Rà các bước setup và đối chiếu DDL với migrations. | Hồ sơ ghi đã chạy Pint, PHPUnit và import SQL trong DB tạm. | `7110c2f`, `progress.md` và hồ sơ S5-17. Import thành công là bằng chứng lịch sử, chưa chứng minh hai cấu trúc trùng nhau. |
| Sprint 6 · Hai hạng mục M6 | Codex đối chiếu các mốc kiểm thử, biên tập phụ lục và hỗ trợ hoàn thiện README, schema. | Người giao việc duyệt kế hoạch và yêu cầu lấy mốc 92. Phần xác nhận bàn giao của Trang chưa được ghi nhận trong hồ sơ này. | Bản thay đổi Sprint 6 và kết quả kiểm chứng đi kèm trong `README.md`. |
