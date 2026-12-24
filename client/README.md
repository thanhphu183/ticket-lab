# client

Trang cho khách mua vé, Vue 3 + Vite.

| Đường dẫn | File | Việc |
|---|---|---|
| `/` | `src/views/EventList.vue` | Danh sách sự kiện |
| `/events/:slug` | `src/views/EventDetail.vue` | Chọn vé, nhập thông tin |
| `/login`, `/register` | `src/views/AuthView.vue` | Tài khoản, `?next=/duong-dan` để quay lại trang cũ |
| `/my-orders` | `src/views/MyOrders.vue` | Vé đã mua khi đăng nhập |
| `/orders/:code` | `src/views/OrderView.vue` | Đếm ngược, thanh toán, vé QR |

## Giao diện

Tailwind 4 + daisyUI 5, chỉ là CSS nên không thêm JavaScript. Màu và font đặt trong `src/style.css`, có theme sáng (`paper`) và tối (`night`), tự theo máy người dùng.
Hình tấm vé là hai utility `ticket` và `ticket-stub`. Người đang đăng nhập nằm trong `src/session.js`.

## Sửa giao diện có tự tải lại

Chạy `make up` ở thư mục gốc trước để có API, rồi:

```sh
npm install
npm run dev   # http://localhost:5180, /api chuyển sang localhost:8000
```

Thanh toán xong bạn sẽ quay về cổng 8080 (bản trong Docker), vì `CLIENT_URL` trỏ vào đó.

## Trang thanh toán

Khách chọn cách trả tiền ở trang đơn hàng (`src/components/PaymentMethods.vue`), rồi sang cổng VNPAY.
Trang của VNPAY không sửa giao diện được. Khi chạy trên máy, trang giả lập ở `../api/resources/views/dev/vnpay.blade.php` dùng cùng màu và font, đổi theme thì sửa cả hai.

## Trong Docker

`Dockerfile` build ra file tĩnh rồi phục vụ bằng nginx, chạy bằng user thường ở cổng 8080.
`nginx.conf.template` chuyển `/api` sang `API_UPSTREAM`. Biến này đọc lúc khởi động, nên đổi môi trường không cần build lại.
