<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\VnPay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VnPayController extends Controller
{
    public function __construct(private VnPay $vnpay, private OrderService $orders) {}

    /** Server-to-server callback. This, not the browser redirect, is what marks an order paid. */
    public function ipn(Request $request): JsonResponse
    {
        [$code, $message] = $this->handle($request->query());

        return response()->json(['RspCode' => $code, 'Message' => $message]);
    }

    /** @return array{string, string} */
    private function handle(array $params): array
    {
        if (! $this->vnpay->verify($params)) {
            return ['97', 'Invalid signature'];
        }

        $txnRef = (string) ($params['vnp_TxnRef'] ?? '');
        $order = Order::where('code', VnPay::orderCode($txnRef))->first();

        if (! $order) {
            return ['01', 'Order not found'];
        }
        if ((int) ($params['vnp_Amount'] ?? 0) !== $order->total * 100) {
            return ['04', 'Invalid amount'];
        }

        $success = ($params['vnp_ResponseCode'] ?? '') === '00' && ($params['vnp_TransactionStatus'] ?? '') === '00';
        if (! $success) {
            return ['00', 'Confirm Success']; // failed attempt: the buyer may retry until the hold expires
        }

        $alreadyDone = in_array($order->status, [OrderStatus::Paid, OrderStatus::RefundNeeded], true);
        $this->orders->markPaid($order, $txnRef);

        return $alreadyDone ? ['02', 'Order already confirmed'] : ['00', 'Confirm Success'];
    }

    public function simulator(Request $request): View
    {
        abort_unless($this->vnpay->verify($request->query()), 400, 'Invalid signature');

        return view('dev.vnpay', ['params' => $request->query()]);
    }

    public function simulate(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'txn_ref' => ['required', 'string'],
            'amount' => ['required', 'integer'],
            'result' => ['required', 'in:success,fail'],
        ]);
        $code = $input['result'] === 'success' ? '00' : '24';

        $params = [
            'vnp_TxnRef' => $input['txn_ref'],
            'vnp_Amount' => $input['amount'],
            'vnp_ResponseCode' => $code,
            'vnp_TransactionStatus' => $code === '00' ? '00' : '02',
        ];
        $params['vnp_SecureHash'] = $this->vnpay->sign($params);

        $this->handle($params);

        return redirect()->away(config('vnpay.client_url').'/orders/'.VnPay::orderCode($input['txn_ref']).'?'.http_build_query($params));
    }
}
