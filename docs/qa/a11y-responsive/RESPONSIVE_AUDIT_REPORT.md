# BeautyPals · Responsive audit

Chrome 158.0.8127.108 trên Windows. So sánh ở 375×900, 768×900 và 1280×900 CSS px. Kiểm tra reflow bổ sung ở 320×900 CSS px. Trang bắt đầu ở vị trí cuộn mặc định và dùng dữ liệu demo sẵn có.

| ID | Page | Viewport | Component | Issue | CSS Root Cause | Fix | Status |
| --- | --- | --- | --- | --- | --- | --- | --- |
| R01 | Product Detail | 375 và 320 | Grid, SKU, bảng INCI | Viewport bị kéo tới 497 px | Track 1fr có automatic minimum dựa trên nội dung bên trong | Dùng minmax(0, 1fr), cho nội dung dài ngắt dòng và giữ cuộn bảng trong vùng riêng | FIXED · 497 → 375 và 497 → 320 |
| R02 | Homepage | 375 và 768 | Minh họa hero | Nắp chai che chữ ở mobile và hũ đè nhãn ở tablet | Các tọa độ tuyệt đối chồng nhau khi vùng minh họa hẹp | Điều chỉnh vị trí caption và chai tại các breakpoint liên quan | FIXED · xác minh bằng pixel và ảnh |

| Before/After | Trang | Lượt hình học gồm 320 | Trường hợp tràn toàn trang |
| --- | --- | --- | --- |
| Before | 35 | 140 | 2 |
| After | 37 | 148 | 0 |

Bảng tài chính và bảng INCI có thể cuộn riêng để đọc đủ cột. Giữ hành vi bảng hai chiều theo phần ngoại lệ của SC 1.4.10. Có thể Tab vào vùng khi cần cuộn. Đã đo mũi tên cuộn ở Admin Settlements.

Ảnh bao gồm storefront, biểu mẫu, các dashboard, bảng nghiệp vụ và các trang đã mở được. Ảnh bổ sung thể hiện lỗi Register, focus bảng và xác nhận xóa bản nháp đang mở. Header dùng nav hiển thị và xuống dòng. Catalog dùng bộ lọc inline. Filter drawer và modal thực sự không thuộc các trạng thái được quan sát.

NOT TESTED · mọi biến thể của dữ liệu dài, thao tác checkout tạo giao dịch, review và chi tiết return thiếu fixture, và trải nghiệm người dùng thực tế trên cảm ứng. Các kiểm tra 320 px giới hạn ở hình học mặc định. Không lấy kết quả 320 px thay cho ba viewport chính.

## Cập nhật nghiệm thu Phase 2

Phase 2 kiểm tra 16 trạng thái trên mỗi chiều rộng 375, 768, 1280 và 320 CSS px. Không ghi nhận tràn ngang toàn trang trong 64 lượt. Gallery nhiều ảnh, Review và chi tiết Return/Refund đã có fixture SQLite. Các trạng thái chưa kiểm tra của Phase 1 ở trên mang tính lịch sử. [Số liệu và bằng chứng Phase 2](PHASE_2_FINAL_REPORT.md#d-responsive)
