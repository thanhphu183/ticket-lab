# ticket-lab

Web bán vé sự kiện để học DevOps: khách đặt và thanh toán vé, admin quản lý sự kiện và check-in.

## Chạy trên máy

Cần Docker Desktop đang bật và `make`.

```sh
make setup   # tạo .env với mật khẩu ngẫu nhiên, chỉ cần lần đầu
make up      # build và chạy tất cả
make seed    # tạo 3 sự kiện mẫu
make admin   # tạo tài khoản admin
```

| Địa chỉ | Nội dung |
|---|---|
| http://localhost:8080 | Trang khách |
| http://localhost:8000/admin | Trang admin |
| http://localhost:8025 | Hộp thư giả, mọi email app gửi đều vào đây |

Lệnh khác: `make logs`, `make ps`, `make test`, `make down` (giữ dữ liệu), `make reset` (**xóa sạch dữ liệu**).

## Cấu trúc

| Thư mục | Nội dung |
|---|---|
| [`api/`](api/README.md) | Laravel: API, admin Filament, worker, scheduler |
| [`client/`](client/README.md) | Vue 3, đóng gói bằng nginx |
| [`infra/`](infra/README.md) | CI/CD, server, K8s (từ bước 2) |
| `docs/` | Tài liệu chung |

## Tài liệu

- [Lộ trình](docs/roadmap.md): đang ở đâu, làm gì tiếp
- [Kiến trúc](docs/architecture.md): các thành phần và luồng đặt vé
- [Quyết định](docs/decisions.md): vì sao chọn như vậy
- [VNPay](docs/vnpay.md): đang giả lập, cách đăng ký sandbox, thẻ test
- [Bảo mật](docs/security.md): đang có gì, còn thiếu gì trước khi lên mạng
- [Làm việc với Claude](docs/claude-workflow.md): chia terminal và vai trò
- [Chọn VPS](docs/vps.md): giá và cấu hình
- [Lỗi thường gặp](docs/troubleshooting.md)
- [Nhật ký học](docs/journal.md): bạn tự ghi
