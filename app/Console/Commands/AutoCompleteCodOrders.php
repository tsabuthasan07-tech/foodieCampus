<?php

namespace App\Console\Commands;

use App\Services\CodSettlementService;
use Illuminate\Console\Command;

class AutoCompleteCodOrders extends Command
{
    protected $signature = 'orders:auto-complete-cod';

    protected $description = 'Otomatis menyelesaikan pesanan COD yang bukti serah terimanya telah diunggah > 2 jam tanpa sengketa.';

    public function handle(CodSettlementService $codService): int
    {
        $completed = $codService->autoCompleteExpiredCodHandovers();
        $this->info("Auto-complete COD selesai: {$completed} pesanan diperbarui.");

        return self::SUCCESS;
    }
}
