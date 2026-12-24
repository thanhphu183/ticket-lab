{{-- Local stand-in for VNPay's own page. Colours and fonts mirror client/src/style.css. --}}
@php
    $methods = ['VNPAYQR' => 'Quét mã QR', 'VNBANK' => 'Thẻ ATM, tài khoản ngân hàng', 'INTCARD' => 'Thẻ quốc tế'];
    $code = App\Services\VnPay::orderCode($params['vnp_TxnRef']);
    $amount = number_format($params['vnp_Amount'] / 100, 0, ',', '.').'đ';
@endphp
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cổng thanh toán giả lập | Vé Sự Kiện</title>
    <style>
        @foreach (['latin' => 'U+0000-0101,U+0104-0127,U+0130-0167,U+016A-019F,U+01A2-01AE,U+01B1-02FF,U+2000-20AA,U+20AC-22FF', 'vietnamese' => 'U+0102-0103,U+0110-0111,U+0128-0129,U+0168-0169,U+01A0-01A1,U+01AF-01B0,U+0300-0301,U+0303-0304,U+0308-0309,U+0323,U+0329,U+1EA0-1EF9,U+20AB'] as $set => $range)
        @font-face { font-family: Text; font-weight: 400; font-display: swap; src: url(/fonts/pay/text-{{ $set }}-400.woff2); unicode-range: {{ $range }} }
        @font-face { font-family: Text; font-weight: 600; font-display: swap; src: url(/fonts/pay/text-{{ $set }}-600.woff2); unicode-range: {{ $range }} }
        @font-face { font-family: Display; font-weight: 200 800; font-display: swap; src: url(/fonts/pay/display-{{ $set }}.woff2); unicode-range: {{ $range }} }
        @endforeach
        :root {
            color-scheme: light dark;
            --page: light-dark(#f1f4f9, #0f1629); --surface: light-dark(#fff, #18213b); --line: light-dark(#d8dfeb, #303c5e);
            --ink: light-dark(#131b33, #e6ebf7); --muted: color-mix(in oklab, var(--ink) 72%, transparent);
            --primary: light-dark(#1f3fd6, #8fa6ff); --on-primary: light-dark(#fff, #0f1629);
            --stub: #ffc93d; --on-stub: #131b33;
        }
        * { box-sizing: border-box; margin: 0 }
        body { min-height: 100dvh; display: grid; place-items: center; padding: 24px 16px; background: var(--page); color: var(--ink); font: 16px/1.5 Text, system-ui, sans-serif }
        main { width: 100%; max-width: 440px }
        h1 { font: 700 28px/1.2 Display, Text, system-ui, sans-serif; text-wrap: balance }
        .note { margin: 8px 0 24px; color: var(--muted) }
        .bill {
            border-radius: 12px; background: var(--surface);
            --top: 132px;
            mask: radial-gradient(circle 9px at 0 var(--top), #0000 98%, #000) left / 51% 100% no-repeat,
                  radial-gradient(circle 9px at 100% var(--top), #0000 98%, #000) right / 51% 100% no-repeat;
        }
        .amount { height: 132px; display: grid; align-content: center; padding: 0 24px; background: var(--stub); color: var(--on-stub); border-bottom: 2px dashed color-mix(in oklab, var(--on-stub) 45%, transparent) }
        .amount strong { font: 700 40px/1.1 Display, Text, system-ui, sans-serif; font-variant-numeric: tabular-nums }
        dl { padding: 24px 24px 0; display: grid; gap: 12px }
        dl div { display: flex; justify-content: space-between; gap: 16px }
        dt { color: var(--muted) } dd { font-weight: 600; text-align: right; overflow-wrap: anywhere }
        form { padding: 24px; display: grid; gap: 12px }
        button { min-height: 48px; padding: 0 16px; border: 1px solid var(--line); border-radius: 8px; background: none; color: var(--ink); font: 600 16px Text, system-ui, sans-serif; cursor: pointer }
        button.primary { border-color: transparent; background: var(--primary); color: var(--on-primary) }
        button:hover { filter: brightness(1.08) } button:not(.primary):hover { border-color: var(--ink) }
        button:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px }
    </style>
</head>
<body>
<main>
    <h1>Cổng thanh toán giả lập</h1>
    <p class="note">Chỉ dùng khi thử trên máy, không có tiền thật. Bạn chọn kết quả muốn thử.</p>
    <section class="bill" aria-label="Thông tin thanh toán">
        <p class="amount"><span>Số tiền</span><strong>{{ $amount }}</strong></p>
        <dl>
            <div><dt>Mã đơn</dt><dd>{{ $code }}</dd></div>
            <div><dt>Cách thanh toán</dt><dd>{{ $methods[$params['vnp_BankCode'] ?? ''] ?? 'Chọn tại cổng' }}</dd></div>
        </dl>
        <form method="post" action="/api/dev/vnpay">
            <input type="hidden" name="txn_ref" value="{{ $params['vnp_TxnRef'] }}">
            <input type="hidden" name="amount" value="{{ $params['vnp_Amount'] }}">
            <button class="primary" name="result" value="success">Thanh toán thành công</button>
            <button name="result" value="fail">Hủy giao dịch</button>
        </form>
    </section>
</main>
</body>
</html>
