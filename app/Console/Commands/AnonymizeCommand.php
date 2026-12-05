<?php

namespace App\Console\Commands;

use App\Services\AnonymizationService;
use Illuminate\Console\Command;

class AnonymizeCommand extends Command
{
    protected $signature = 'zawodozapis:anonymize {--months= : Liczba miesięcy od zakończenia wydarzenia} {--force : Bez pytania o potwierdzenie}';

    protected $description = 'Anonimizuje dane osobowe rozliczonych zamówień po okresie retencji (kwoty i statusy pozostają)';

    public function handle(AnonymizationService $service): int
    {
        $months = (int) ($this->option('months') ?? config('zawodozapis.retention_months', 24));
        if ($months < 1) {
            $this->error('Okres retencji musi wynosić co najmniej 1 miesiąc.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm("Zanonimizować zamówienia wydarzeń zakończonych ponad {$months} mies. temu? Operacji nie można cofnąć.")) {
            return self::SUCCESS;
        }
        $count = $service->anonymizeEventsOlderThan($months);
        $this->info("Zanonimizowano zamówień: {$count}.");

        return self::SUCCESS;
    }
}
