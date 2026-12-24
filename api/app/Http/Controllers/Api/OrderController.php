<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Services\OrderService;
use App\Services\VnPay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function store(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'event' => ['required', 'string'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.ticket_type_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $event = Event::where('is_published', true)
            ->where('starts_at', '>', now())
            ->where('slug', $data['event'])
            ->firstOrFail();

        $order = $orders->place(
            $event,
            ['name' => $data['name'], 'email' => $data['email'], 'user_id' => $request->user()?->id],
            collect($data['items'])->pluck('quantity', 'ticket_type_id')->map(fn ($q) => (int) $q)->all(),
        );

        return response()->json(['data' => $this->present($order)], 201);
    }

    /** Matched by account, never by email: nobody has proven they own the email they typed. */
    public function mine(Request $request): JsonResponse
    {
        $orders = Order::where('user_id', $request->user()->id)->with('event')->latest('id')->limit(50)->get();

        return response()->json(['data' => $orders->map(fn (Order $order) => [
            'code' => $order->code,
            'status' => $order->status->value,
            'total' => $order->total,
            'event' => ['title' => $order->event->title, 'starts_at' => $order->event->starts_at->toIso8601String()],
        ])]);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json(['data' => $this->present($order)]);
    }

    public function pay(Request $request, Order $order, VnPay $vnpay): JsonResponse
    {
        $method = $request->validate(['method' => ['nullable', Rule::in(VnPay::METHODS)]])['method'] ?? null;

        abort_unless(
            $order->status === OrderStatus::Pending && $order->expires_at->isFuture(),
            409,
            'Đơn hàng không còn chờ thanh toán.',
        );

        return response()->json(['payment_url' => $vnpay->paymentUrl($order, $request->ip(), $method)]);
    }

    private function present(Order $order): array
    {
        $order->load(['event', 'items.ticketType', 'tickets.ticketType']);

        return [
            'code' => $order->code,
            'status' => $order->status->value,
            'total' => $order->total,
            'expires_at' => $order->expires_at->toIso8601String(),
            'customer_name' => $order->customer_name,
            'event' => [
                'title' => $order->event->title,
                'slug' => $order->event->slug,
                'venue' => $order->event->venue,
                'starts_at' => $order->event->starts_at->toIso8601String(),
            ],
            'items' => $order->items->map(fn (OrderItem $item) => [
                'name' => $item->ticketType->name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ]),
            'tickets' => $order->tickets->map(fn (Ticket $ticket) => [
                'code' => $ticket->code,
                'type' => $ticket->ticketType->name,
                'qr' => 'data:image/png;base64,'.base64_encode($ticket->qrPng()),
            ]),
        ];
    }
}
