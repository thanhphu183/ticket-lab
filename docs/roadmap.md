# Lộ trình

Mỗi bước có "xong khi" để tự kiểm tra. Chưa đạt thì chưa sang bước sau.

## 1. App + Docker Compose

- [x] API, admin, client, thanh toán giả lập
- [x] Đăng ký, đăng nhập bằng email và mật khẩu
- [x] Compose chạy đủ các thành phần
- [ ] Bạn tự đọc hiểu `api/Dockerfile` và `compose.yaml`, giải thích lại được từng khối

Xong khi: `make up` chạy được, và bạn trả lời được các câu hỏi ở `infra/README.md`.

## 2. CI (GitHub Actions)

- [x] Đẩy code lên GitHub: https://github.com/thanhphu183/ticket-lab
- [ ] Mỗi lần push: test, kiểm tra format, build client
- [ ] Build image `linux/amd64`, đẩy lên GHCR, tag theo commit SHA
- [ ] Quét lỗ hổng image và thư viện

Xong khi: một PR làm hỏng test thì không merge được.

## 3. CD lên VPS bằng Compose

- [ ] Thuê VPS (xem `vps.md`), khóa SSH bằng key, bật firewall
- [ ] Domain, HTTPS tự động
- [ ] Tự deploy khi merge vào `main`, có cách quay lại bản cũ
- [ ] Xong danh sách "trước khi mở ra internet" trong `security.md`
- [ ] VNPay sandbox thật, email thật
- [ ] Xác minh email và quên mật khẩu (cần email thật)
- [ ] Đăng nhập Google. Chỉ gắn vào tài khoản có sẵn khi email đã xác minh
- [ ] Backup database hằng ngày và **đã thử khôi phục**

Xong khi: merge là web tự cập nhật, và bạn quay lại bản cũ được trong vài phút.

## 4. K8s trên máy (k3d)

- [ ] Viết tay Deployment, Service, Ingress, ConfigMap, Secret
- [ ] Liveness, readiness, giới hạn CPU/RAM
- [ ] Migrate bằng Job
- [ ] Đóng gói lại bằng Helm

Xong khi: xóa một pod giữa lúc đang đặt vé mà khách không thấy lỗi.

## 5. K8s trên VPS (k3s) + GitOps

- [ ] k3s, cert-manager
- [ ] Argo CD deploy từ Git
- [ ] Rolling update, rollback, tự tăng số pod (HPA)

Xong khi: không còn gõ `kubectl apply` bằng tay lên server.

## 6. Vận hành

- [ ] Prometheus, Grafana, gom log, cảnh báo
- [ ] Load test lúc mở bán bằng k6
- [ ] Cố tình làm hỏng: tắt Redis, đầy ổ đĩa, deploy bản lỗi

Xong khi: bạn biết hệ thống lỗi trước khi khách báo.

## 7. Terraform

- [ ] VPS, DNS, firewall bằng code

Xong khi: xóa server và dựng lại từ đầu chỉ bằng code và bản backup.
