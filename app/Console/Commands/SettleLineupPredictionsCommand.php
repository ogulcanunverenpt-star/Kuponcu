<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('betly:settle-lineup-predictions {--limit=50 : Maximum fixtures to process per run}')]
#[Description('Scores first-11 predictions against published starting lineups and awards Elo')]
class SettleLineupPredictionsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(LineupPredictionService $service): int
    {
        $settled = 0;

        foreach ($service->dueFixtures((int) $this->option('limit')) as $fixture) {
            $settled += $service->settleFixture($fixture);
        }

        $this->info("Settled {$settled} lineup prediction(s).");

        return self::SUCCESS;
    }
}
