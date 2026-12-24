# Quyết định

Mục mới thêm vào cuối. Đổi ý thì viết mục mới và ghi rõ nó thay mục nào, không sửa mục cũ.

## 1. App nguyên khối, không microservices (2026-12-24)
API và admin chung một app Laravel, client tách riêng. Có 2 image độc lập là đủ để học deploy.
Đánh đổi: không tập được service mesh hay gọi chéo giữa các service.

## 2. Một image cho web, worker và scheduler (2026-12-24)
Cùng code thì cùng phiên bản, không có chuyện worker chạy code cũ hơn web.

## 3. FrankenPHP thay cho nginx + php-fpm (2026-12-24)
Một container một tiến trình, hợp với Docker và K8s hơn, chạy bằng user thường.
Đánh đổi: ít phổ biến hơn php-fpm ở các hệ thống cũ.

## 4. Giữ vé bằng UPDATE có điều kiện, không khóa bằng Redis (2026-12-24)
Database đã là nơi lưu số vé, thêm khóa Redis chỉ thêm một chỗ có thể sai.

## 5. Có trang giả lập VNPay (2026-12-24)
Làm việc được khi chưa có tài khoản sandbox và chưa có domain để nhận IPN. Nó dùng đúng code ký và xử lý IPN thật.
Bật bằng `VNPAY_SIMULATOR`, và không bao giờ hoạt động khi `APP_ENV=production`.

## 6. Không cài `openspout` (2026-12-24)
Filament 5 cần `openspout` 4.x để nhập/xuất Excel, nhưng bản này dính lỗi [GHSA-84qc-g7hh-cwgg](https://github.com/openspout/openspout/security/advisories/GHSA-84qc-g7hh-cwgg) (file độc hại làm hết RAM).
App không dùng nhập/xuất, nên khai báo `replace` trong `api/composer.json` để không cài nó.
Hệ quả: tính năng import/export của Filament sẽ lỗi. Khi Filament hỗ trợ bản đã vá (sau 5.16.0) thì bỏ `replace`.

## 7. Tailwind + daisyUI cho client (2026-12-24)
Đẹp sẵn, có sáng/tối, chỉ là CSS. PrimeVue và Element Plus nhiều component hơn nhưng nặng hơn mức app này cần.
Đánh đổi: cần hộp thoại hay bảng phức tạp thì phải tự viết phần JavaScript.

## 8. Đăng nhập bằng cookie session, không dùng JWT (2026-12-24)
Client và API cùng tên miền nên session là đủ, đăng xuất có hiệu lực ngay, JavaScript không đọc được cookie đăng nhập.
Session nằm trong Redis nên chạy nhiều bản api vẫn được.

## 9. Mua vé không bắt buộc có tài khoản (2026-12-24)
Bắt đăng ký trước khi mua làm nhiều khách bỏ đi. "Vé của tôi" chỉ hiện đơn đặt **lúc đang đăng nhập**, không gom theo email,
vì chưa xác minh email thì ai cũng có thể đăng ký bằng email người khác để xem vé của họ.
