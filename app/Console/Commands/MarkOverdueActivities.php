<?php

namespace App\Console\Commands;

use App\Models\Activite;
use Illuminate\Console\Command;

class MarkOverdueActivities extends Command
{
    protected $signature = 'repes:mark-overdue-activities';
    protected $description = 'Marque en retard les activités dont l’échéance est dépassée';

    public function handle(): int
    {
        $count = 0;
        Activite::whereDate('end_date', '<', now())
            ->whereNotIn('status', [Activite::STATUS_COMPLETED, Activite::STATUS_CANCELLED, Activite::STATUS_LATE])
            ->chunkById(100, function ($activities) use (&$count) {
                foreach ($activities as $activity) {
                    if ($activity->markLateIfOverdue()) {
                        $count++;
                    }
                }
            });

        $this->info($count.' activité(s) marquée(s) en retard.');

        return self::SUCCESS;
    }
}
