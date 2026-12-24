<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Release tickets held by unpaid orders past their deadline';

    public function handle(OrderService $orders): int
    {
        $this->info("Expired {$orders->expireOverdue()} order(s).");

        return self::SUCCESS;
    }
}
