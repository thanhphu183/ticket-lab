# Bảo mật

## Đang có

| Lớp | Cách làm | Ở đâu |
|---|---|---|
| Thanh toán | IPN phải có chữ ký HMAC-SHA512, đúng số tiền, gọi lặp lại không sinh thêm vé | `api/app/Services/VnPay.php`, `VnPayController.php` |
| Thẻ của khách | Không bao giờ đi qua app, khách nhập ở trang VNPay | |
| Mật khẩu | Băm bcrypt, tối thiểu 8 ký tự, admin tối thiểu 10 | `AuthController.php`, `CreateAdmin.php` |
| Dò mật khẩu | 5 lần mỗi phút mỗi tài khoản và IP, 30 lần mỗi phút mỗi IP | `AppServiceProvider.php` |
| Phiên đăng nhập | Cookie HttpOnly, SameSite=Lax, đổi mã phiên khi đăng nhập, admin tách khỏi khách | `config/auth.php` |
| Giả mạo request (CSRF) | Kiểm tra nguồn gửi hoặc token | `routes/api.php` |
| Mã đơn | Ngẫu nhiên 20 ký tự, có giới hạn số lần gọi | `OrderService.php` |
| Trình duyệt | CSP, chặn nhúng iframe, không gửi URL đơn hàng cho trang khác | `client/nginx.conf.template`, `SecurityHeaders.php` |
| Container | Chạy bằng user thường, bỏ hết quyền kernel | `Dockerfile`, `compose.yaml` |
| Mạng | Client không kết nối được database, cổng chỉ mở ở `127.0.0.1` | `compose.yaml` |
| Bí mật | Sinh ngẫu nhiên trong `.env`, không vào Git hay image | `Makefile`, `.gitignore`, `.dockerignore` |
| Thư viện | Composer chặn gói dính cảnh báo bảo mật | `decisions.md` mục 6 |

## Bắt buộc trước khi mở ra internet (bước 3)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `VNPAY_SIMULATOR=false`
- [ ] HTTPS, HSTS, `SESSION_SECURE_COOKIE=true`
- [ ] Bí mật mới hoàn toàn, không dùng lại của máy cá nhân
- [ ] Xác thực hai lớp cho admin (Filament có sẵn), giới hạn IP nếu được
- [ ] SSH chỉ dùng key, tắt đăng nhập root, firewall chỉ mở 22, 80, 443
- [ ] Không mở cổng PostgreSQL, Redis, Mailpit. Lưu ý: cổng Docker mở ra có thể **đi vòng qua ufw**
- [ ] Đặt mật khẩu cho Redis
- [ ] Xác minh email
- [ ] Backup có mã hóa và đã thử khôi phục

## Trong CI (bước 2)

- [ ] `composer audit`, `npm audit`, quét image, quét bí mật lỡ commit
- [ ] Ghim phiên bản image và GitHub Actions theo digest hoặc SHA
- [x] Token của GitHub Actions chỉ có quyền tối thiểu (`contents: read` trong `api.yml`)
- [x] Ruleset `protect-main`: vào `main` phải qua PR và check `test`, `build` phải xanh

## Khi lên K8s (bước 4, 5)

- [ ] `runAsNonRoot`, `readOnlyRootFilesystem`, bỏ hết capabilities
- [ ] NetworkPolicy thay cho việc tách mạng của Compose
- [ ] Bí mật mã hóa bằng Sealed Secrets hoặc SOPS, vì Secret của K8s chỉ là base64
