#!/usr/bin/env bash
# Facts for the test-payment skill. The screen can look right while the data is wrong.
#   check.sh preflight      is the local stack ready? creates the test event when missing
#   check.sh order CODE     what the database and the mailbox say about one order
set -euo pipefail
cd "$(dirname "$0")/../../../.."

sql() { docker compose exec -T postgres psql -U tickets -d tickets -v ON_ERROR_STOP=1 -At "$@"; }
api_env() { docker compose exec -T api printenv "$1" || true; }

case "${1:-}" in
preflight)
  docker compose exec -T api true 2>/dev/null || { echo "STOP: hệ thống chưa chạy. Chạy: make up"; exit 1; }
  [ "$(api_env APP_ENV)" != production ] || { echo "STOP: đây là production"; exit 1; }
  [ "$(api_env VNPAY_SIMULATOR)" = true ] || { echo "STOP: đang nối VNPay thật, skill này chỉ dùng với trang giả lập"; exit 1; }
  curl -fsS -m 10 http://localhost:8080/api/ready >/dev/null || { echo "STOP: API chưa sẵn sàng. Xem: make logs"; exit 1; }
  curl -fsS -m 10 http://localhost:8025/api/v1/info >/dev/null || { echo "STOP: Mailpit không phản hồi"; exit 1; }
  sql >/dev/null <<'SQL'
insert into events (title, slug, description, venue, starts_at, is_published, created_at, updated_at)
values ('Test thanh toán', 'test-thanh-toan', 'Dùng cho skill /test-payment.', 'Localhost', now() + interval '1 year', true, now(), now())
on conflict (slug) do update set starts_at = excluded.starts_at, is_published = true;
insert into ticket_types (event_id, name, price, quantity, reserved, max_per_order, created_at, updated_at)
select id, 'Vé test', 10000, 100000, 0, 4, now(), now() from events e
where slug = 'test-thanh-toan' and not exists (select 1 from ticket_types where event_id = e.id);
SQL
  echo "READY event=http://localhost:8080/events/test-thanh-toan run_email=run-$(date +%s)@example.test"
  ;;
order)
  code="${2:-}"
  [[ "$code" =~ ^[A-Z0-9]{20}$ ]] || { echo "Mã đơn phải gồm 20 ký tự A-Z, 0-9"; exit 2; }
  row=$(sql -F ' ' -v code="$code" <<'SQL'
select 'status=' || o.status, 'total=' || o.total,
       'bought=' || (select sum(quantity) from order_items where order_id = o.id),
       'tickets=' || (select count(*) from tickets where order_id = o.id),
       'account=' || coalesce(u.email, 'guest')
from orders o left join users u on u.id = o.user_id where o.code = :'code';
SQL
)
  [ -n "$row" ] || { echo "Không có đơn $code"; exit 1; }
  # The worker sends the mail a moment after payment.
  for _ in 1 2 3 4 5; do
    mails=$(curl -fsS -m 10 "http://localhost:8025/api/v1/search?query=$code" | python3 -c 'import json,sys; print(json.load(sys.stdin)["messages_count"])')
    [[ "$row" == status=paid* && "$mails" = 0 ]] || break
    sleep 1
  done
  echo "$row mails=$mails"
  ;;
*) echo "Cách dùng: check.sh preflight | order CODE"; exit 2 ;;
esac
