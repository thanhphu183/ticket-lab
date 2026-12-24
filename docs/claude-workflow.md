# Làm việc với Claude

## Mỗi terminal một vùng

| Mở `claude` ở | Vai trò | Ai làm chính |
|---|---|---|
| `ticket-lab/` | Điều phối: tổng quan, việc liên quan nhiều phần, docs chung | Claude |
| `api/` | Lập trình Laravel | Claude làm, bạn review |
| `client/` | Lập trình Vue | Claude làm, bạn review |
| `infra/` | **Người hướng dẫn DevOps** | **Bạn làm**, Claude giải thích và soát |

Claude tự đọc `CLAUDE.md` ở thư mục đang mở và các thư mục cha, nên chỉ cần mở đúng chỗ.

Bình thường mở 2 terminal là đủ: thư mục gốc và `infra/`. Chỉ mở thêm `api/` hoặc `client/` khi có việc riêng ở đó.

## Test mua vé trên Chrome: `/test-payment`

Mở `claude --chrome` ở `ticket-lab/`, chạy `make up`, rồi gõ `/test-payment`. Claude mua vé hai lượt như người dùng thật
(khách vãng lai, và có tài khoản với một lần hủy giao dịch), đối chiếu database và email, rồi báo đạt hay không đạt.

Skill nằm ở `.claude/skills/test-payment/`. Lần chạy đầu nó tạo sự kiện "Test thanh toán", chỉ có trên máy.
Skill chỉ chạy với cổng giả lập, và không thay cho `make test`.

## Tránh giẫm chân nhau

- Hai phiên không cùng sửa một thư mục. Cần làm song song trong một thư mục thì dùng git worktree.
- Thay đổi cả API lẫn client thì làm ở thư mục gốc.
- Các phiên không thấy hội thoại của nhau. Chúng biết việc của nhau qua docs và git, nên docs phải đúng.

## Một vòng học ở `infra/`

1. "Bước tiếp theo là gì, vì sao cần nó?"
2. Tự viết file hoặc gõ lệnh.
3. "Soát giúp file này, chỉ gợi ý, đừng sửa."
4. Chạy thử, cố tình làm hỏng rồi tự sửa.
5. Ghi 3 dòng vào `docs/journal.md`: đã làm gì, hỏng ở đâu, hiểu ra điều gì.
