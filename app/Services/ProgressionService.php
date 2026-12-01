<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\Avancement;
use App\Models\User;
use App\Notifications\RepesAlertNotification;
use App\Support\AuditLogger;
use DomainException;

class ProgressionService
{
    public function submit(Activite $activity, User $author, float $rate, ?string $comment): Avancement
    {
        if ($rate < 0 || $rate > 100) {
            throw new DomainException('Le taux doit être compris entre 0 et 100.');
        }

        if ($activity->hasPendingAvancement()) {
            throw new DomainException('Un avancement est déjà en validation pour cette activité.');
        }

        $progress = $activity->avancements()->create([
            'author_id' => $author->id,
            'rate' => $rate,
            'comment' => $comment,
            'status' => Avancement::STATUS_PENDING,
        ]);

        if ($activity->status !== Activite::STATUS_CANCELLED) {
            $activity->forceFill(['status' => Activite::STATUS_IN_VALIDATION])->save();
        }

        AuditLogger::record('advancement.submitted', $progress, ['rate' => $rate], $author->id);

        // Les validateurs (coordinateur, suivi-évaluation, admins) sont notifiés de la soumission.
        User::whereHas('role.permissions', fn ($q) => $q->where('code', 'advancements.validate'))
            ->where('active', true)
            ->where('id', '!=', $author->id)
            ->get()
            ->each(fn (User $validator) => $validator->notify(new RepesAlertNotification(
                'advancement_submitted',
                'Avancement à valider : '.$activity->title.' ('.$rate.' %) — soumis par '.$author->name,
                route('activites.show', $activity)
            )));

        return $progress;
    }

    public function validate(Avancement $progress, User $validator): Avancement
    {
        if ($progress->status !== Avancement::STATUS_PENDING) {
            throw new DomainException('Cet avancement a déjà été traité.');
        }

        $progress->forceFill([
            'status' => Avancement::STATUS_VALIDATED,
            'validated_by' => $validator->id,
            'validated_at' => now(),
            'rejection_reason' => null,
        ])->save();

        $activity = $progress->activite;
        $status = (float) $progress->rate >= 100
            ? Activite::STATUS_COMPLETED
            : ($activity->isOverdue() ? Activite::STATUS_LATE : Activite::STATUS_IN_PROGRESS);
        $activity->forceFill(['status' => $status])->save();

        AuditLogger::record('advancement.validated', $progress, ['rate' => $progress->rate], $validator->id);

        $progress->author?->notify(new RepesAlertNotification(
            'advancement_validated',
            'Avancement validé : '.$activity->title.' ('.$progress->rate.' %)',
            route('activites.show', $activity)
        ));

        return $progress;
    }

    public function reject(Avancement $progress, User $validator, string $reason): Avancement
    {
        if (trim($reason) === '') {
            throw new DomainException('Le motif de rejet est obligatoire.');
        }

        if ($progress->status !== Avancement::STATUS_PENDING) {
            throw new DomainException('Cet avancement a déjà été traité.');
        }

        $progress->forceFill([
            'status' => Avancement::STATUS_REJECTED,
            'validated_by' => $validator->id,
            'validated_at' => now(),
            'rejection_reason' => $reason,
        ])->save();

        $activity = $progress->activite;
        $activity->forceFill(['status' => $activity->isOverdue() ? Activite::STATUS_LATE : Activite::STATUS_IN_PROGRESS])->save();

        AuditLogger::record('advancement.rejected', $progress, ['reason' => $reason], $validator->id);

        $progress->author?->notify(new RepesAlertNotification(
            'advancement_rejected',
            'Avancement rejeté : '.$activity->title.' — '.$reason,
            route('activites.show', $activity)
        ));

        return $progress;
    }
}
