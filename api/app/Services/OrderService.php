<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Mail\TicketsIssued;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * @param  array{name: string, email: string, user_id?: int|null}  $customer
     * @param  array<int, int>  $quantities  ticket_type_id => quantity
     */
    public function place(Event $event, array $customer, array $quantities): Order
    {
        // Same lock order in every request, otherwise two mixed orders can deadlock.
        ksort($quantities);

        return DB::transaction(function () use ($event, $customer, $quantities) {
            $types = $event->ticketTypes()->whereKey(array_keys($quantities))->get()->keyBy('id');
            $total = 0;

            foreach ($quantities as $typeId => $quantity) {
                $type = $types->get($typeId);
                if (! $type) {
                    throw ValidationException::withMessages(['items' => 'Loại vé không thuộc sự kiện này.']);
                }
                if ($quantity > $type->max_per_order) {
                    throw ValidationException::withMessages(['items' => "Tối đa {$type->max_per_order} vé {$type->name} mỗi đơn."]);
                }
                if (! $this->reserve($typeId, $quantity)) {
                    throw ValidationException::withMessages(['items' => "Vé {$type->name} không còn đủ số lượng."]);
                }
                $total += $type->price * $quantity;
            }

            $order = Order::create([
                'code' => Str::upper(Str::random(Order::CODE_LENGTH)),
                'user_id' => $customer['user_id'] ?? null,
                'event_id' => $event->id,
                'customer_name' => $customer['name'],
                'customer_email' => $customer['email'],
                'total' => $total,
                'status' => OrderStatus::Pending,
                'expires_at' => now()->addMinutes(config('vnpay.hold_minutes')),
            ]);

            foreach ($quantities as $typeId => $quantity) {
                $order->items()->create([
                    'ticket_type_id' => $typeId,
                    'quantity' => $quantity,
                    'unit_price' => $types[$typeId]->price,
                ]);
            }

            return $order;
        });
    }

    /** Safe to call more than once: payment providers retry their webhooks. */
    public function markPaid(Order $order, string $paymentRef): Order
    {
        [$order, $issued] = DB::transaction(function () use ($order, $paymentRef) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (in_array($order->status, [OrderStatus::Paid, OrderStatus::RefundNeeded], true)) {
                if ($order->payment_ref !== $paymentRef) {
                    Log::critical('Order was paid twice, refund the second payment', [
                        'order' => $order->code, 'payment_ref' => $paymentRef,
                    ]);
                }

                return [$order, false];
            }

            $hasTickets = $order->status === OrderStatus::Pending || $this->reserveAgain($order);

            $order->update([
                'status' => $hasTickets ? OrderStatus::Paid : OrderStatus::RefundNeeded,
                'paid_at' => now(),
                'payment_ref' => $paymentRef,
            ]);

            if (! $hasTickets) {
                Log::critical('Payment arrived after tickets were released, refund needed', ['order' => $order->code]);

                return [$order, false];
            }

            foreach ($order->items as $item) {
                for ($i = 0; $i < $item->quantity; $i++) {
                    $order->tickets()->create([
                        'code' => (string) Str::uuid(),
                        'ticket_type_id' => $item->ticket_type_id,
                    ]);
                }
            }

            return [$order, true];
        });

        if ($issued) {
            Mail::to($order->customer_email)->queue(new TicketsIssued($order));
        }

        return $order;
    }

    /** Releases the tickets of unpaid orders whose hold has run out. */
    public function expireOverdue(): int
    {
        $expired = 0;

        Order::where('status', OrderStatus::Pending)
            ->where('expires_at', '<=', now())
            ->eachById(function (Order $overdue) use (&$expired) {
                $expired += DB::transaction(function () use ($overdue) {
                    $order = Order::whereKey($overdue->id)->lockForUpdate()->first();
                    if ($order?->status !== OrderStatus::Pending) {
                        return 0; // paid in the meantime
                    }
                    foreach ($order->items()->orderBy('ticket_type_id')->get() as $item) {
                        TicketType::whereKey($item->ticket_type_id)->decrement('reserved', $item->quantity);
                    }
                    $order->update(['status' => OrderStatus::Expired]);

                    return 1;
                });
            });

        return $expired;
    }

    /** One conditional UPDATE: the database decides, so concurrent buyers cannot oversell. */
    private function reserve(int $typeId, int $quantity): bool
    {
        return TicketType::whereKey($typeId)
            ->whereRaw('reserved + ? <= quantity', [$quantity])
            ->increment('reserved', $quantity) === 1;
    }

    private function reserveAgain(Order $order): bool
    {
        $items = $order->items()->orderBy('ticket_type_id')->get();
        $done = [];

        foreach ($items as $item) {
            if (! $this->reserve($item->ticket_type_id, $item->quantity)) {
                foreach ($done as $reserved) {
                    TicketType::whereKey($reserved->ticket_type_id)->decrement('reserved', $reserved->quantity);
                }

                return false;
            }
            $done[] = $item;
        }

        return true;
    }
}
