# BeautyPals · Keyboard test matrix

Gửi phím vào Chrome theo trình tự, không dùng chuột trong các thao tác bàn phím. Đối chiếu activeElement và trạng thái thực tế. Các ô NOT TESTED dành cho thao tác chưa chạy hoặc chưa xác minh. N/A dành cho phím không áp dụng.

| Page | Component | Tab | Enter | Space | Escape | Focus | Result |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Homepage | Skip link | PASS | PASS | N/A | N/A | PASS · main-content | PASS |
| Login | Hiện/ẩn mật khẩu | PASS | PASS | PASS | N/A | PASS · Shift+Tab quay lại mật khẩu | PASS |
| Register | Validation khi bỏ trống | PASS | PASS | NOT TESTED | N/A | PASS · summary và mô tả email | PASS |
| Catalog | Tìm kiếm và sort | PASS | PASS · tìm kiếm | NOT TESTED | Gửi phím, chưa xác minh trạng thái đóng | PASS · outline. Mũi tên đổi sort | PASS cho các thao tác đã xác minh |
| Product Detail | Chuyển giữa nhiều ảnh | NOT TESTED | NOT TESTED | NOT TESTED | N/A | NOT TESTED | Thiếu sản phẩm demo có nhiều thumbnail trong mẫu |
| Checkout | Địa chỉ / submit | PASS | NOT TESTED · tránh đặt hàng | NOT TESTED | N/A | PASS · mũi tên đổi radio, focus đến nút | PASS cho các thao tác đã xác minh |
| Vendor Product Detail | Mở/đóng xác nhận xóa | PASS | PASS · mở | NOT TESTED | PASS · đóng | PASS · checkbox khi mở, trigger khi đóng | PASS |
| Vendor Product Create | Thêm/xóa trường SKU | PASS | PASS · xóa | PASS · thêm | N/A | PASS · trường SKU tương ứng | PASS |
| Admin Ingredients | Thêm/xóa alias | PASS | PASS · xóa | PASS · thêm | N/A | PASS · input mới và quay lại nút thêm | PASS |
| Admin Settlements | Vùng cuộn bảng | PASS | N/A | NOT TESTED | N/A | PASS · mũi tên cuộn ngang | PASS |
| Màn hình còn lại | Luồng bàn phím từng control | NOT TESTED | NOT TESTED | NOT TESTED | NOT TESTED | NOT TESTED | Có quét axe ở các trang đã mở |

Kiểm tra có quan sát trực tiếp trong trình duyệt bổ sung xác nhận Tab đến skip link, Enter chuyển focus vào main, Tab tiếp tục đến Khám phá sản phẩm, Enter mở Catalog và Tab đến trường Từ khóa. Ma trận cũng dùng các lượt gửi phím lặp lại trong Chrome cho các vai trò đã đăng nhập.

Đăng nhập dùng tài khoản demo có sẵn. POST Register trống chỉ kiểm tra validation. Thay đổi SKU, alias và lựa chọn địa chỉ chỉ diễn ra trong UI. Không gửi lệnh mua, xóa, đối soát hoặc hoàn tiền.

## Cập nhật nghiệm thu Phase 2

| Trang | Thao tác được kiểm tra | Kết quả |
| --- | --- | --- |
| Product Detail gallery | Tab/Shift+Tab qua thumbnail, Space/Enter đổi ảnh, Tab thoát nhóm | PASS 4/4 viewport trên fixture |
| Review | Tab tới số sao, mũi tên đổi lựa chọn, Shift+Tab quay lại, Enter gửi form trống | PASS, focus trở về tóm tắt lỗi và lỗi nối với select |
| Return/Refund | Tab/Shift+Tab tới các control có trong fixture | PASS cho các mẫu kiểm tra. Giao dịch thực tế NOT TESTED |
| Vendor xác nhận xóa bản nháp | Space mở disclosure, Escape đóng | PASS 4/4 viewport. Focus quay về trigger |
| Admin xác nhận xóa thành phần | Enter mở hộp xác nhận, hủy trước khi gửi | Xem kết quả và lời đọc thực tế trong ma trận screen reader |

[Báo cáo Phase 2 và ma trận NVDA](PHASE_2_FINAL_REPORT.md#c-screen-reader)
