# Hướng Dẫn Host Demo Công Khai Bằng Cloudflare Tunnel

Tài liệu này hướng dẫn cách mở đường dẫn HTTPS công khai cho ứng dụng **BeautyPals** đang chạy trên Docker (`http://localhost:8081`) bằng **Cloudflare Tunnel** (miễn phí, không cần tên miền riêng, không cần mở port router).

> **Lưu ý:** Hệ thống đã được cấu hình sẵn `$middleware->trustProxies(at: '*');` trong `bootstrap/app.php` để Laravel nhận diện đúng giao thức HTTPS khi đi qua Cloudflare Tunnel.

---

## 1. Yêu cầu trước khi chạy
1. **Docker Desktop** đang bật và các container đã khởi chạy:
   ```powershell
   docker compose up -d
   ```
2. Kiểm tra trang web hoạt động bình thường ở máy cá nhân tại: `http://localhost:8081`.

---

## 2. Cài đặt `cloudflared` (chỉ làm 1 lần)
Mở PowerShell và chạy:
```powershell
winget install --id Cloudflare.cloudflared --accept-source-agreements --accept-package-agreements
```
*(Sau khi cài xong, mở một cửa sổ PowerShell mới để nhận lệnh `cloudflared`.)*

---

## 3. Mở đường dẫn công khai khi demo
Mở PowerShell và chạy:
```powershell
cloudflared tunnel --url http://localhost:8081
```
*(Hoặc gọi trực tiếp đường dẫn cài đặt mặc định trên Windows: `& "C:\Program Files (x86)\cloudflared\cloudflared.exe" tunnel --url http://localhost:8081`.)*

Terminal sẽ hiển thị đường dẫn dạng:
```text
https://<ten-ngau-nhien>.trycloudflare.com
```
Gửi đường dẫn này cho giảng viên hoặc thành viên nhóm để truy cập trực tiếp từ bất kỳ thiết bị nào.

---

## 4. Lưu ý trong quá trình demo
- **Giữ cửa sổ PowerShell chạy `cloudflared` và Docker Desktop luôn mở** trong suốt thời gian demo.
- Nếu tắt cửa sổ PowerShell hoặc tắt máy, đường dẫn cũ sẽ ngừng hoạt động; khi chạy lại lệnh trên sẽ sinh ra một đường dẫn `trycloudflare.com` mới.
- **Tài khoản demo** (mật khẩu chung `Password123!`):
  - **Customer:** `customer@beautypals.test`
  - **Vendor:** `vendor@beautypals.test`
  - **Admin:** `admin@beautypals.test`

