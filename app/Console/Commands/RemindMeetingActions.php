<?php

namespace App\Console\Commands;

use App\Models\MeetingAction;
use App\Notifications\RepesAlertNotification;
use Illuminate\Console\Command;

class RemindMeetingActions extends Command
{
    protected $signature = 'repes:remind-actions';
    protected $description = 'Relance les responsables des actions de réunion proches de l’échéance ou en retard';

    public function handle(): int
    {
        $count = 0;

        MeetingAction::with(['owner', 'meeting.organizer'])
            ->where('status', MeetingAction::STATUS_OPEN)
            ->where(function ($q) {
                $q->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<=', now()->subDay());
            })
            ->whereDate('due_date', '<=', now()->addDays(3))
            ->each(function (MeetingAction $action) use (&$count) {
                $late = $action->isOverdue();
                $label = ($late ? 'Action en retard : ' : 'Action à échéance proche : ').$action->title;

                if ($action->owner) {
                    $action->owner->notify(new RepesAlertNotification('action_reminder', $label, route('meetings.show', $action->meeting_id)));
                    $count++;
                }

                if ($late && $action->due_date->diffInDays(now()) >= 7 && $action->meeting?->organizer && $action->meeting->organizer->id !== $action->owner_id) {
                    $action->meeting->organizer->notify(new RepesAlertNotification('action_escalation', 'Relance — '.$label, route('meetings.show', $action->meeting_id)));
                    $count++;
                }

                $action->forceFill(['last_reminded_at' => now()])->save();
            });

        $this->info("$count relance(s) envoyée(s).");

        return self::SUCCESS;
    }
}
