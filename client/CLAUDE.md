# client: Vue 3, Vite, vue-router, Tailwind 4, daisyUI 5

Vai trò: lập trình viên Vue. Người dùng biết Vue ở mức cơ bản, giải thích khi dùng thứ ít gặp.

## Quy tắc

- `<script setup>`, JavaScript, giao diện bằng class daisyUI và Tailwind. Không thêm thư viện component có JavaScript khi chưa thật cần.
- Mọi lần gọi API đi qua `src/api.js`, luôn dùng đường dẫn tương đối `/api`. Không viết cứng địa chỉ server: một image phải chạy được ở mọi môi trường.
- Không tin URL khi VNPay chuyển về. Trạng thái đơn lấy từ API.
- Chữ hiển thị bằng tiếng Việt. Màu dùng tên của theme (`primary`, `base-100`...), không viết mã màu trong component.
- Mỗi trang có đủ trạng thái: đang tải, rỗng, lỗi kèm cách làm tiếp.

## Trước khi báo xong

Chạy `npm run build`, rồi mở trang thật xem ở điện thoại (375px) và máy tính, nền sáng và tối. Đổi trang, cách gọi API hoặc nginx thì cập nhật `README.md` ở đây trong cùng lần làm. Quy tắc docs chung ở `../CLAUDE.md`.
