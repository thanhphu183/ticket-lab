---
name: test-payment
description: Use when testing the ticket purchase and payment flow of ticket-lab in a real Chrome browser with claude-in-chrome, after changing checkout, payment, order, login or email code, or when asked to "test thanh toán", "test mua vé" or check that buying a ticket still works.
---

# Test luồng thanh toán bằng Chrome

Đi hai lượt mua như người dùng thật, rồi đối chiếu với database và email. Một mục chỉ **ĐẠT** khi cả màn hình lẫn `check.sh` cùng đúng.

Chỉ dùng với hệ thống trên máy và cổng thanh toán giả lập.

## Chuẩn bị

1. `bash .claude/skills/test-payment/scripts/check.sh preflight`. In ra `STOP` thì dừng và báo người dùng. In ra `READY` thì lấy `event` và `run_email`.
2. Gọi skill `claude-in-chrome`, nạp công cụ, mở một tab mới cho lượt test.
3. Trên header có nút "Đăng xuất" thì bấm, để lượt 1 là khách.

## Thao tác trên trình duyệt

- Tìm nút bằng `find` rồi bấm theo `ref`. Trang thay đổi sau mỗi bước thì tìm lại.
- Shop ở cổng 8080, cổng thanh toán giả lập ở 8000. `browser_batch` có thể bị từ chối khi tab vừa đổi cổng. Gộp lệnh khi còn ở cùng một cổng; bấm từng lệnh riêng ở lúc sang cổng thanh toán và lúc quay về.
- Chụp màn hình ở mỗi chỗ ghi **Thấy**.

## Lượt 1: khách, trả tiền thành công

1. Mở `event`, thêm 1 vé, họ tên `Khach Test`, email `run_email`, bấm "Giữ vé". **Thấy** "Hoàn tất thanh toán" và đồng hồ đếm ngược. Ghi lại mã đơn trong URL.
2. Chọn "Thẻ quốc tế", bấm "Thanh toán". **Thấy** cổng giả lập ghi 10.000đ, đúng mã đơn, "Thẻ quốc tế".
3. Bấm "Thanh toán thành công". **Thấy** "Vé của bạn đã sẵn sàng" và 1 mã QR.
4. `check.sh order <mã đơn>` phải ra `status=paid total=10000 bought=1 tickets=1 account=guest mails=1`.

## Lượt 2: có tài khoản, bỏ dở, hủy rồi trả lại

1. Đăng ký bằng `run_email`, mật khẩu `chi-dung-de-test`. **Thấy** "Vé của tôi" trên header.
2. Mở `event`. **Thấy** họ tên và email điền sẵn. Thêm 2 vé, bấm "Giữ vé", ghi lại mã đơn.
3. Bấm logo về trang chủ. **Thấy** nhắc "Bạn đang giữ vé". Bấm "Thanh toán tiếp".
4. Bấm "Thanh toán", rồi "Hủy giao dịch". **Thấy** "chưa thành công" và đồng hồ vẫn chạy. `check.sh` phải ra `status=pending bought=2 tickets=0 mails=0`.
5. Bấm "Thanh toán" lần nữa, rồi "Thanh toán thành công". **Thấy** 2 mã QR.
6. Mở "Vé của tôi". **Thấy** đơn "Đã thanh toán". `check.sh` phải ra `status=paid total=20000 bought=2 tickets=2 account=<run_email> mails=1`.

## Báo cáo

| Mục | Kết quả | Bằng chứng |
|---|---|---|
| Khách mua, trả tiền thành công | | |
| Nhắc đơn đang giữ dở | | |
| Hủy giao dịch, vé vẫn được giữ | | |
| Trả lại lần hai thành công | | |
| Đơn gắn với tài khoản | | |
| Email vé, đúng 1 thư mỗi đơn | | |

Ghi ĐẠT hoặc KHÔNG ĐẠT, bằng chứng là dòng `check.sh` hoặc điều thấy trên màn hình. Nói thêm lỗi giao diện gặp trên đường đi.

Có mục KHÔNG ĐẠT: xem `docker compose logs --tail=50 api worker`, báo nguyên nhân nghi ngờ, **chờ người dùng đồng ý rồi mới sửa code**. Xong thì đóng tab đã mở.
