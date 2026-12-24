<?php

namespace App\Services;

use App\Models\Order;
use RuntimeException;

class VnPay
{
    /** VNPay opens straight on the chosen method when given one of these bank codes. */
    public const METHODS = ['VNPAYQR', 'VNBANK', 'INTCARD'];

    public function paymentUrl(Order $order, string $ip, ?string $method = null): string
    {
        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => config('vnpay.tmn_code'),
            'vnp_Amount' => $order->total * 100,
            'vnp_CurrCode' => 'VND',
            // VNPay rejects a reused TxnRef, so each attempt gets its own suffix.
            'vnp_TxnRef' => $order->code.now()->format('ymdHis'),
            'vnp_OrderInfo' => "Thanh toan don hang {$order->code}",
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => config('vnpay.client_url')."/orders/{$order->code}",
            'vnp_IpAddr' => $ip,
            'vnp_CreateDate' => now('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_ExpireDate' => $order->expires_at->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
        ];
        if ($method) {
            $params['vnp_BankCode'] = $method;
        }
        $params['vnp_SecureHash'] = $this->sign($params);

        $base = config('vnpay.simulator')
            ? config('app.url').'/api/dev/vnpay'
            : config('vnpay.url');

        return $base.'?'.http_build_query($params);
    }

    /** @param array<string, mixed> $params */
    public function sign(array $params): string
    {
        $secret = config('vnpay.hash_secret');
        if (blank($secret)) {
            throw new RuntimeException('VNPAY_HASH_SECRET is not set.');
        }

        $params = array_filter(
            $params,
            fn ($value, $key) => str_starts_with($key, 'vnp_')
                && ! in_array($key, ['vnp_SecureHash', 'vnp_SecureHashType'], true)
                && is_scalar($value) && (string) $value !== '',
            ARRAY_FILTER_USE_BOTH,
        );
        ksort($params);

        return hash_hmac('sha512', http_build_query($params), $secret);
    }

    /** @param array<string, mixed> $params */
    public function verify(array $params): bool
    {
        $hash = $params['vnp_SecureHash'] ?? null;

        return is_string($hash) && hash_equals($this->sign($params), strtolower($hash));
    }

    public static function orderCode(string $txnRef): string
    {
        return substr($txnRef, 0, Order::CODE_LENGTH);
    }
}
