# Lỗi thường gặp

## Build image báo `server certificate not trusted` hoặc `self-signed certificate in certificate chain`
Mạng có tường lửa kiểm tra HTTPS (hay gặp ở mạng công ty). Máy tin chứng chỉ của tường lửa, container thì không.

Xem ai ký chứng chỉ:

```sh
echo | openssl s_client -connect cdn.alpinelinux.org:443 2>/dev/null | openssl x509 -noout -issuer
```

Nếu là tên tường lửa, xuất CA đó (macOS) rồi build lại:

```sh
security find-certificate -c "<CN của issuer>" -p /Library/Keychains/System.keychain > .certs/extra-ca.pem
```

CA chỉ được dùng lúc build, không nằm trong image. **Đừng** sửa bằng cách tắt kiểm tra TLS.
Ở mạng bình thường, để file này rỗng.

## `composer require` báo gói bị chặn vì security advisory
Đọc cảnh báo trước, đừng tắt kiểm tra. Xem ví dụ ở mục 6 trong `decisions.md`.

## `run "make setup" first`
Chưa có file `.env`. Chạy `make setup`.

## `failed to connect to the docker API`
Docker Desktop chưa bật.

## CI báo `Test directory ".../tests/Unit" not found`
Git không quản lý thư mục rỗng nên CI không có thư mục này. Giữ nó bằng file `.gitkeep`.

## CI báo `MissingAppKeyException`
`.env` không nằm trong Git (đúng như vậy). CI tự tạo `.env` tạm từ `.env.example` rồi chạy `php artisan key:generate`.

## Push bị từ chối: `without workflow scope`
Token của `gh` thiếu quyền sửa workflow. Chạy `gh auth refresh -h github.com -s workflow`.
