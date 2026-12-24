<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $revenue = (int) Order::where('status', OrderStatus::Paid)->sum('total');

        return [
            Stat::make('Doanh thu', number_format($revenue, 0, ',', '.').'đ'),
            Stat::make('Vé đã bán', Ticket::count()),
            Stat::make('Đơn chờ thanh toán', Order::where('status', OrderStatus::Pending)->count()),
            Stat::make('Đơn cần hoàn tiền', Order::where('status', OrderStatus::RefundNeeded)->count()),
        ];
    }
}
