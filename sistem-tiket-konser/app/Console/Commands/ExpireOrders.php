<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Kedaluwarsakan pesanan yang lewat batas bayar dan kembalikan kuota tiket';

    public function handle(OrderService $orders): int
    {
        $this->info($orders->expireOverdue().' pesanan dikedaluwarsakan.');

        return self::SUCCESS;
    }
}
