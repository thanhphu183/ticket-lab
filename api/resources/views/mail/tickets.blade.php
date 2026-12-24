<h2>{{ $order->event->title }}</h2>
<p>Chào {{ $order->customer_name }}, đơn {{ $order->code }} đã thanh toán.</p>
<p>{{ $order->event->venue }}, {{ $order->event->starts_at->copy()->setTimezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</p>
@foreach ($order->tickets as $ticket)
    <div style="margin: 24px 0">
        <strong>{{ $ticket->ticketType->name }}</strong><br>
        <img src="{{ $message->embedData($ticket->qrPng(), $ticket->code.'.png', 'image/png') }}" width="200" alt="QR {{ $ticket->code }}"><br>
        <small>{{ $ticket->code }}</small>
    </div>
@endforeach
