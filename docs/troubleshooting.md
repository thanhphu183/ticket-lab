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
