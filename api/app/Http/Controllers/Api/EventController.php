<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
    public function index(): JsonResponse
    {
        $events = Event::where('is_published', true)
            ->where('starts_at', '>', now())
            ->withMin('ticketTypes', 'price')
            ->orderBy('starts_at')
            ->get();

        return response()->json(['data' => $events->map(fn (Event $event) => [
            ...$this->summary($event),
            'price_from' => $event->ticket_types_min_price,
        ])]);
    }

    public function show(string $slug): JsonResponse
    {
        $event = Event::where('is_published', true)->where('slug', $slug)->with('ticketTypes')->firstOrFail();

        return response()->json(['data' => [
            ...$this->summary($event),
            'description' => $event->description,
            'hold_minutes' => config('vnpay.hold_minutes'),
            'ticket_types' => $event->ticketTypes->sortBy('price')->values()->map(fn (TicketType $type) => [
                'id' => $type->id,
                'name' => $type->name,
                'price' => $type->price,
                'available' => $type->available(),
                'max_per_order' => $type->max_per_order,
            ]),
        ]]);
    }

    private function summary(Event $event): array
    {
        return [
            'title' => $event->title,
            'slug' => $event->slug,
            'venue' => $event->venue,
            'starts_at' => $event->starts_at->toIso8601String(),
        ];
    }
}
