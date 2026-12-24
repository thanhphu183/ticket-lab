# Kiến trúc

```mermaid
flowchart LR
    B[Trình duyệt] -->|:8080| C[client<br/>nginx + Vue]
    B -->|:8000/admin| A
    C -->|/api| A[api<br/>Laravel]
    A --> P[(PostgreSQL)]
    A --> R[(Redis)]
    R -->|queue| W[worker]
    W --> M[SMTP / Mailpit]
    S[scheduler] -->|mỗi phút| P
    V[VNPay] -->|IPN| A
```

`api`, `worker`, `scheduler` và `migrate` dùng **chung một image**, chỉ khác câu lệnh chạy.
Khi lên K8s, chúng sẽ là 3 Deployment và 1 Job.

| Thành phần | Việc | Chạy nhiều bản được không |
|---|---|---|
| client | Phục vụ file tĩnh, chuyển `/api` sang api | Được |
| api | API và admin, session nằm trong Redis | Được |
| worker | Gửi email vé | Được |
| scheduler | Nhả vé quá hạn mỗi phút | Chỉ nên 1 |
| migrate | Tạo bảng rồi thoát | Chạy một lần mỗi lần deploy |
| postgres, redis | Dữ liệu, nằm trong volume | Không |

## Luồng đặt vé

1. `POST /api/orders` giữ vé 10 phút. Đơn ở trạng thái `pending`.
2. `POST /api/orders/{code}/pay` trả về link thanh toán có chữ ký.
3. Khách trả tiền. VNPay gọi **server tới server** vào `/api/payments/vnpay/ipn`.
4. IPN hợp lệ thì đơn thành `paid`, sinh vé, đẩy email vào queue.
5. Trang đơn hàng hỏi lại server mỗi 3 giây nên tự đổi sang "Đã thanh toán".

Trình duyệt quay về **không** làm đơn thành đã trả tiền, vì ai cũng sửa được URL. Chỉ IPN có chữ ký mới được.

## Trạng thái đơn

| Trạng thái | Nghĩa |
|---|---|
| `pending` | Đang giữ vé, chờ tiền |
| `paid` | Đã trả tiền, đã sinh vé |
| `expired` | Quá hạn, vé đã nhả |
| `refund_needed` | Tiền đến sau khi vé đã nhả và bán hết, cần hoàn |

## Chống bán lố

`ticket_types.reserved` là số vé đang giữ cộng đã bán. Giữ vé là **một câu UPDATE có điều kiện**
(`reserved + n <= quantity`), nên database quyết định ai được vé, kể cả khi chạy nhiều bản api.

## Kiểm tra sức khỏe

| Đường dẫn | Dùng cho | Kiểm tra |
|---|---|---|
| `api:8000/up` | liveness | Tiến trình còn sống |
| `api:8000/api/ready` | readiness | Kết nối được PostgreSQL và Redis |
| `client:8080/healthz` | cả hai | nginx còn sống |
