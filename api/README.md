# api

Laravel 13: API cho client, trang admin (Filament), worker và scheduler.

## Endpoint

| Method | Đường dẫn | Việc |
|---|---|---|
| GET | `/api/events` | Sự kiện đang mở bán |
| GET | `/api/events/{slug}` | Chi tiết và số vé còn |
| GET | `/api/auth/me` | Người đang đăng nhập, `null` nếu là khách |
| POST | `/api/auth/register`, `/login`, `/logout` | Tài khoản bằng email và mật khẩu |
| GET | `/api/my/orders` | Đơn của người đang đăng nhập |
| POST | `/api/orders` | Giữ vé, tạo đơn, không cần tài khoản |
| GET | `/api/orders/{code}` | Trạng thái đơn, vé và QR khi đã trả tiền |
| POST | `/api/orders/{code}/pay` | Lấy link thanh toán, `method` tùy chọn: `VNPAYQR`, `VNBANK`, `INTCARD` |
| GET | `/api/payments/vnpay/ipn` | VNPay gọi vào |
| GET | `/up`, `/api/ready` | Liveness, readiness |
| GET, POST | `/api/dev/vnpay` | Trang giả lập, chỉ có khi bật simulator |

Tạo đơn:

```json
{ "event": "slug", "name": "An", "email": "an@example.test", "items": [{ "ticket_type_id": 1, "quantity": 2 }] }
```

## Đăng nhập

Dùng cookie session (lưu trong Redis), không dùng JWT. Các route `auth/*`, `my/*` và `POST /api/orders` có chống giả mạo request:
trình duyệt tự gửi đủ, còn `curl` hay k6 thì thêm header `Sec-Fetch-Site: same-origin`.

Sai mật khẩu quá 5 lần mỗi phút thì bị chặn tạm thời. Admin và khách chung bảng `users`, khác nhau ở `is_admin`, nhưng đăng nhập riêng (guard `admin` và `web`).

Mã đơn là chuỗi ngẫu nhiên 20 ký tự. Ai có mã thì xem được đơn, nên coi nó như mật khẩu của đơn.

## Lệnh riêng

| Lệnh | Việc |
|---|---|
| `php artisan orders:expire` | Nhả vé của đơn quá hạn, scheduler chạy mỗi phút |
| `php artisan admin:create` | Tạo admin hoặc đặt lại mật khẩu |

## Biến môi trường riêng

| Biến | Mặc định | Ý nghĩa |
|---|---|---|
| `CLIENT_URL` | `http://localhost:8080` | Nơi khách quay về sau thanh toán |
| `ORDER_HOLD_MINUTES` | 10 | Thời gian giữ vé |
| `ORDER_RATE_LIMIT` | 30 | Số lần đặt vé tối đa mỗi phút mỗi IP |
| `VNPAY_SIMULATOR` | false (Compose: true) | Trang thanh toán giả |
| `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET` | | Tài khoản sandbox |

## Chỗ cần đọc trước

- `app/Services/OrderService.php`: giữ vé, nhận tiền, nhả vé
- `app/Services/VnPay.php`: ký và kiểm tra chữ ký
- `tests/Feature/`: mô tả hành vi mong muốn
- `Dockerfile`: một image cho 3 vai trò

Test dùng SQLite trong bộ nhớ, không cần Docker: `php artisan test`.
