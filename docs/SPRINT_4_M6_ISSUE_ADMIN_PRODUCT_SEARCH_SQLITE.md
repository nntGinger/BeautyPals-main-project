# Nháp issue · Tìm sản phẩm trong trang kiểm duyệt trả 500 trên SQLite

**Trạng thái:** Chờ Trang duyệt trước khi đăng.

Admin dùng ô tìm theo tên ở `GET /admin/products` nhận HTTP 500 trên SQLite khi có sản phẩm trong danh mục. Lỗi được xác nhận trên Docker Compose local, PHP 8.4.27, SQLite trong bộ nhớ tại commit `372de5c`. Kết quả trên MySQL 8.0 đang chờ xác minh. Lỗi thuộc cú pháp truy vấn theo hệ quản trị, chưa có bằng chứng SQL injection.

## Vị trí và bằng chứng

[ProductModerationController::index](../app/Http/Controllers/Admin/ProductModerationController.php#L24) bind từ khóa trong biểu thức `LIKE`, nhưng đối số `ESCAPE` được viết theo quy tắc chuỗi có dấu gạch chéo ngược. SQLite diễn giải đối số đó thành nhiều ký tự và từ chối truy vấn.

Trong kiểm thử với tài khoản Admin và một sản phẩm có tên `M6 Serum`, tìm từ khóa thông thường `Serum` phải trả HTTP 200 và hiển thị sản phẩm. Kết quả thực tế là HTTP 500 với lỗi `ESCAPE expression must be a single character`. Danh mục trống có thể trả 200, nên ca kiểm tra cần có bản ghi mẫu.

## Hướng sửa

Dùng một ký tự escape cố định tương thích SQLite và MySQL, theo cách truy vấn đã dùng trong [UserController](../app/Http/Controllers/Admin/UserController.php#L41) và [Ingredient](../app/Models/Ingredient.php#L31). Escape chính ký tự đó cùng với `%` và `_` trong từ khóa rồi tiếp tục truyền pattern dưới dạng tham số bind.

## Tiêu chí kiểm tra lại

- Với dữ liệu mẫu, Admin tìm `Serum` và nhận HTTP 200 cùng đúng sản phẩm trên cả SQLite và MySQL 8.0.
- Từ khóa chứa `%`, `_` hoặc ký tự escape được xử lý theo nghĩa ký tự thường. Bộ lọc trạng thái và phân trang vẫn hoạt động.
- Customer và Vendor vẫn bị chặn bởi quyền Admin.
