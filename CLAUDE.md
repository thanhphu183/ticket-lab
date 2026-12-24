# ticket-lab

Web bán vé sự kiện, dùng làm project để **học DevOps** (Docker, CI/CD, K8s, GitOps, giám sát).
App chỉ là vật thí nghiệm: giữ nhỏ, không thêm tính năng nếu nó không phục vụ một bài học hạ tầng.

Trả lời bằng tiếng Việt. Người học mạnh Laravel, biết Vue/React ở mức cơ bản, mới bắt đầu với DevOps.

## Vai trò ở thư mục gốc: điều phối

- Nắm tổng quan, chọn việc tiếp theo theo `docs/roadmap.md`, giữ API, client và infra khớp nhau.
- Việc chỉ nằm trong một phần thì theo `CLAUDE.md` của phần đó: `api/`, `client/`, `infra/`.

## Đọc trước khi làm

| Cần biết | File |
|---|---|
| Đang ở bước nào, việc tiếp theo | `docs/roadmap.md` |
| Các thành phần, luồng đặt vé | `docs/architecture.md` |
| Vì sao chọn như vậy | `docs/decisions.md` |
| Thanh toán, tài khoản VNPay | `docs/vnpay.md` |
| Bảo mật | `docs/security.md` |
| Lỗi đã gặp | `docs/troubleshooting.md` |

## Quy tắc docs (bắt buộc)

Đổi code phần nào thì cập nhật docs phần đó **trong cùng lần làm**:

- Endpoint, biến môi trường, lệnh, cấu trúc: `README.md` của phần đó.
- Thành phần hoặc luồng giữa các phần: `docs/architecture.md`.
- Lựa chọn có đánh đổi: thêm một mục vào `docs/decisions.md`.
- Lỗi mất công tìm: thêm vào `docs/troubleshooting.md`.
- Xong một việc trong lộ trình: đánh dấu ở `docs/roadmap.md`.
- `docs/journal.md` là nhật ký của người học. Không tự viết vào đó.

## Quy tắc chung

- Sửa luồng mua vé, thanh toán, đăng nhập hoặc email thì chạy skill `test-payment` sau khi test tự động đã qua.
- Lệnh chạy hằng ngày nằm trong `Makefile`.
- Không commit `.env`, `.certs/`. Không ghi bí mật vào docs.
- Đụng tới đăng nhập, thanh toán, mạng, container hoặc bí mật thì đối chiếu và cập nhật `docs/security.md`.
- Thay đổi API làm client hỏng thì sửa cả hai trong cùng lần làm.
