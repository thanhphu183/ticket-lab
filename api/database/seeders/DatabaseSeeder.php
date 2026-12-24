<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $events = [
            ['Đêm nhạc Acoustic Mùa Xuân', 'Nhà hát Lớn Hà Nội', 30, [['Thường', 250000, 200], ['VIP', 800000, 20]]],
            ['DevOps Meetup 2027', 'Toong Tràng Thi, Hà Nội', 45, [['Vé tham dự', 100000, 80]]],
            ['Flash sale: 5 vé cuối', 'Sân vận động Mỹ Đình', 60, [['Khán đài A', 500000, 5]]],
        ];

        foreach ($events as [$title, $venue, $days, $types]) {
            $event = Event::firstOrCreate(['slug' => str($title)->slug()->toString()], [
                'title' => $title,
                'venue' => $venue,
                'description' => 'Sự kiện mẫu để thử luồng đặt vé.',
                'starts_at' => now()->addDays($days)->setTime(13, 0),
                'is_published' => true,
            ]);
            foreach ($types as [$name, $price, $quantity]) {
                $event->ticketTypes()->firstOrCreate(['name' => $name], ['price' => $price, 'quantity' => $quantity]);
            }
        }
    }
}
