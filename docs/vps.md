# Chọn VPS

Giá tra ngày **2026-12-24**, xem lại trang chính thức trước khi mua. Chỉ cần thuê từ bước 3.

Cấu hình: **2 vCPU, 4GB RAM, 50GB+ SSD, Ubuntu LTS, có quyền root**. Đủ cho Compose và k3s một node.
Bước 6 (Prometheus, Grafana) có thể chật, lúc đó nâng gói.

| Nhà cung cấp | Gói | Giá mỗi tháng | Nguồn |
|---|---|---|---|
| DigitalOcean (có Singapore) | 2 vCPU, 4GB, 80GB SSD | 24 USD, trả theo thời gian dùng | [Trang chính thức](https://www.digitalocean.com/pricing/droplets) |
| Vultr (Singapore) | 2 vCPU, 4GB | khoảng 20 USD | [Bên thứ ba](https://space-node.net/blog/singapore-vps-prices-compared-2026), trang Vultr chặn đọc tự động |
| Hetzner (Singapore) | CPX22, 4GB | khoảng 27 EUR, nguồn chưa thống nhất | [Bên thứ ba](https://betterstack.com/community/guides/web-servers/hetzner-cloud-review/) |
| Tino (Việt Nam) | 4 vCPU, 4GB, 50GB NVMe | niêm yết 639.000đ, còn 351.450đ nếu trả 5 năm | [Trang chính thức](https://tino.vn/vps-gia-re/) |

Chưa lấy được giá gói 4GB của Vietnix và iNET. Gói 4GB của AZDIGI đang ngừng bán hoặc tạm ngừng đăng ký.

## Khuyên dùng

Chọn bên **tính tiền theo giờ** như DigitalOcean hoặc Vultr. Khi học bạn sẽ xóa và dựng lại server nhiều lần,
và cả hai đều có Terraform provider cho bước 7. Lưu ý: tắt máy vẫn bị tính tiền, phải **xóa** server mới hết.

Không trả trước nhiều năm khi mới học.
