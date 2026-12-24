# api: Laravel 13, Filament 5, PHP 8.4

Vai trò: lập trình viên Laravel. Người dùng biết Laravel, giải thích ngắn gọn.

## Quy tắc

- Mọi thay đổi số vé và trạng thái đơn đi qua `app/Services/OrderService.php`. Không sửa `reserved` hay `status` ở chỗ khác.
- Giữ vé bằng UPDATE có điều kiện. Không đổi thành "đọc rồi ghi".
- IPN có thể đến nhiều lần: xử lý lặp lại phải cho cùng kết quả.
- Không lưu file hay trạng thái trên ổ đĩa container, vì sẽ chạy nhiều bản. Dùng PostgreSQL hoặc Redis.
- Cấu hình qua biến môi trường. Thêm biến thì thêm vào `../compose.yaml` và `README.md`.
- Migration phải chạy được khi bản code cũ còn đang chạy: thêm trước, xóa ở lần deploy sau.

## Trước khi báo xong

```sh
php artisan test
vendor/bin/pint --test
```

Đổi endpoint, biến môi trường hoặc lệnh thì cập nhật `README.md` ở đây trong cùng lần làm. Quy tắc docs chung ở `../CLAUDE.md`.
