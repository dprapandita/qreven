<?php

namespace App\Console\Commands;

use App\Enums\TicketOrderStatus;
use App\Jobs\ExpireTicketOrder;
use App\Models\TicketOrder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireOverdueTicketOrders extends Command
{
    protected $signature = 'orders:expire-overdue';

    protected $description = 'Expire pending ticket orders whose payment window has passed';

    public function handle(): int
    {
        $processed = 0;
        $failed = 0;

        TicketOrder::query()
            ->where('status_pembayaran', TicketOrderStatus::Pending->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('expires_at')
            ->chunkById(100, function ($orders) use (&$processed, &$failed): void {
                foreach ($orders as $order) {
                    try {
                        (new ExpireTicketOrder($order))->handle();
                        $processed++;
                    } catch (\Throwable $exception) {
                        $failed++;
                        Log::error('Gagal memproses pesanan kedaluwarsa', [
                            'order_id' => $order->id,
                            'message' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("Pesanan kedaluwarsa diproses: {$processed}, gagal: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
