# infra

Hiện hạ tầng gồm `../compose.yaml`, `../api/Dockerfile`, `../client/Dockerfile` và CI ở `../.github/workflows/`.

## CI

| Workflow | Chạy khi | Làm gì |
|---|---|---|
| `api.yml` | Mọi PR, và push vào `main` | Test và kiểm tra format (Pint) cho `api/` |
| `client.yml` | Mọi PR, và push vào `main` | Build `client/` |

Ruleset `protect-main` trên GitHub yêu cầu check `test` và `build` xanh mới merge được vào `main`. Đó là tên job trong `api.yml` và `client.yml`: đổi tên job thì sửa cả ruleset, nếu không PR sẽ chờ mãi.

## Bài tập bước 1

Mở `claude` ở thư mục này, tự trả lời rồi nhờ Claude chấm.

1. Vì sao `api/Dockerfile` copy `composer.json` trước, copy code sau?
2. `api`, `worker`, `scheduler` khác nhau ở đâu?
3. `make down` rồi `make up` thì đơn hàng còn không? Vì sao?
4. Vì sao `postgres` không mở cổng ra ngoài mà `api` vẫn kết nối được?
5. `/up` và `/api/ready` khác nhau thế nào? K8s dùng mỗi cái để làm gì?

Làm hỏng rồi sửa:

- `docker compose stop worker`, mua một vé. Cái gì vẫn chạy, cái gì không? Bật lại thì sao?
- `docker compose stop redis`, mở trang chủ và `/api/ready`. Đọc `make logs`.
- `docker compose stop scheduler`, đặt vé rồi không trả tiền. Sau 10 phút vé có về không?
