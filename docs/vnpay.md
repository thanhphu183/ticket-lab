# VNPay

Đọc từ tài liệu chính thức ngày 2026-12-24: [API thanh toán](https://sandbox.vnpayment.vn/apis/docs/thanh-toan-pay/pay.html), [thẻ test](https://sandbox.vnpayment.vn/apis/vnpay-demo/).

## Hiện tại

**Chưa nối VNPay thật và chưa cần tài khoản.** Code ký link và xử lý IPN đã viết theo tài liệu VNPay 2.1.0,
còn trang thanh toán là trang giả lập trên máy (`VNPAY_SIMULATOR=true`), dùng khóa bí mật tự sinh trong `.env`.

| | Giả lập (đang dùng) | Sandbox | Thật |
|---|---|---|---|
| Đăng ký | Không | Có, bằng form | Có, làm việc với VNPay |
| Tiền | Không có | Tiền giả, thẻ test | Tiền thật |
| Cần địa chỉ công khai có HTTPS | Không | Có, để nhận IPN | Có |

## Đăng ký sandbox (nên làm ở bước 3)

1. Mở https://pay.vnpaytest.vn/dev-registration. Form hỏi: tên website, địa chỉ website, email, IPN URL.
2. IPN URL phải là địa chỉ công khai có SSL: `https://<domain>/api/payments/vnpay/ipn`.
3. VNPay gửi thông tin kết nối về email, gồm `vnp_TmnCode` (mã website) và `vnp_HashSecret` (khóa ký).
4. Tự điền vào `.env` trên server. **Không dán khóa vào chat, docs hay Git.**

```sh
VNPAY_SIMULATOR=false
VNPAY_TMN_CODE=<mã website>
VNPAY_HASH_SECRET=<khóa ký>
CLIENT_URL=https://<domain>
APP_URL=https://<domain admin>
```

Chưa có domain thì nối sandbox chỉ thử được một nửa: khách trả tiền được, nhưng VNPay không gọi IPN vào `localhost` được,
nên đơn đứng ở "Đang xác nhận thanh toán".

## Thẻ test

| Loại | Số thẻ | Thông tin |
|---|---|---|
| NCB, thành công | 9704198526191432198 | NGUYEN VAN A, phát hành 07/15, OTP 123456 |
| NCB, không đủ tiền | 9704195798459170488 | NGUYEN VAN A, phát hành 07/15 |
| Visa 3DS, thành công | 4456530000001096 | NGUYEN VAN A, hết hạn 12/26, CVC 123 |

Ngày hết hạn của thẻ quốc tế có thể đổi, xem lại trang thẻ test khi dùng.

## Cần nhớ

- Mã giao dịch (`vnp_TxnRef`) không được trùng trong ngày, nên mỗi lần bấm trả tiền app thêm giờ phút giây vào sau mã đơn.
- Trả lời IPN bằng `00` hoặc `02` thì VNPay dừng. Trả lời khác hoặc quá giờ thì VNPay gọi lại, tối đa 10 lần, cách nhau 5 phút.
- VNPay ngừng gọi lại mà app vẫn chưa ghi nhận thì phải đối soát bằng tay. Đây là việc nên có cảnh báo ở bước 6.

## Lên môi trường thật

Tài liệu đã đọc không nói điều kiện. Cần hỏi VNPay về hợp đồng, hồ sơ kinh doanh và phí. Project học thì dừng ở sandbox là đủ.
