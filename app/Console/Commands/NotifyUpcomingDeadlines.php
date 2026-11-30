<?php

namespace App\Console\Commands;

use App\Models\Activite;
use App\Notifications\RepesAlertNotification;
use Illuminate\Console\Command;

class NotifyUpcomingDeadlines extends Command
{
    protected $signature = 'repes:notify-deadlines {--days=7}';
    protected $description = 'Notifie les responsables des activités dont l’échéance approche ou est dépassée';

    public function handle(): int
    {
        $count = 0;
        Activite::with('owner')
            ->whereNotIn('status', [Activite::STATUS_COMPLETED, Activite::STATUS_CANCELLED])
            ->whereDate('end_date', '<=', now()->addDays((int) $this->option('days')))
            ->each(function (Activite $a) use (&$count) {
                if (! $a->owner) {
                    return;
                }
                $late = $a->end_date->isPast();
                $a->owner->notify(new RepesAlertNotification(
                    $late ? 'late' : 'deadline',
                    ($late ? 'Activité en retard : ' : 'Échéance proche : ').$a->title,
                    route('activites.show', $a)
                ));
                $count++;
            });

        $this->info("$count notification(s) envoyée(s).");

        return self::SUCCESS;
    }
}
