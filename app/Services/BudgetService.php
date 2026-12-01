<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\Expense;
use App\Models\User;
use App\Notifications\RepesAlertNotification;
use App\Support\AuditLogger;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class BudgetService
{
    public const ALERT_THRESHOLD = 0.9;

    public function recordExpense(User $user, array $data, ?UploadedFile $receipt = null): Expense
    {
        if ((float) $data['amount'] <= 0) {
            throw new DomainException('Le montant doit être positif.');
        }

        $expense = new Expense($data + ['created_by' => $user->id, 'status' => Expense::STATUS_RECORDED]);
        $expense->save();

        if ($receipt) {
            $expense->receipt_path = $receipt->store('expenses/'.$expense->id, 'local');
            $expense->save();
        }

        AuditLogger::record('expense.recorded', $expense, ['amount' => (float) $expense->amount], $user->id);
        $this->checkAlert($expense);

        return $expense;
    }

    public function validate(Expense $expense, User $validator): Expense
    {
        if ($expense->status !== Expense::STATUS_RECORDED) {
            throw new DomainException('Seule une dépense enregistrée peut être validée.');
        }

        $expense->forceFill([
            'status' => Expense::STATUS_VALIDATED,
            'validated_by' => $validator->id,
            'validated_at' => now(),
        ])->save();

        AuditLogger::record('expense.validated', $expense, ['amount' => (float) $expense->amount], $validator->id);
        $expense->creator?->notify(new RepesAlertNotification(
            'expense_validated',
            'Dépense validée : '.$expense->label.' ('.number_format((float) $expense->amount, 0, ',', ' ').' FCFA)',
            route('budget.index')
        ));
        $this->checkAlert($expense);

        return $expense;
    }

    public function cancel(Expense $expense, User $actor, string $reason): Expense
    {
        if (trim($reason) === '') {
            throw new DomainException('Le motif d’annulation est obligatoire.');
        }
        if ($expense->status !== Expense::STATUS_RECORDED) {
            throw new DomainException('Seule une dépense en attente peut être annulée.');
        }

        $expense->forceFill([
            'status' => Expense::STATUS_CANCELLED,
            'cancel_reason' => $reason,
        ])->save();

        AuditLogger::record('expense.cancelled', $expense, ['reason' => $reason], $actor->id);

        return $expense;
    }

    /** Consommation = dépenses validées uniquement. */
    public function summary(Activite $activity): array
    {
        $consumed = (float) Expense::where('activite_id', $activity->id)->where('status', Expense::STATUS_VALIDATED)->sum('amount');
        $planned = (float) $activity->budget;

        return ['planned' => $planned, 'consumed' => $consumed, 'rate' => $planned > 0 ? round($consumed / $planned * 100, 2) : null];
    }

    public function pendingCount(): int
    {
        return Expense::where('status', Expense::STATUS_RECORDED)->count();
    }

    public function checkAlert(Expense $expense): bool
    {
        $activity = $expense->activite;
        if (! $activity) {
            return false;
        }

        $summary = $this->summary($activity);
        if ($summary['rate'] === null || $summary['rate'] < self::ALERT_THRESHOLD * 100) {
            return false;
        }

        $message = sprintf('Budget de « %s » consommé à %s %%.', $activity->title, $summary['rate']);
        User::whereHas('role.permissions', fn ($q) => $q->where('code', 'budget.manage'))->each(
            fn (User $u) => $u->notify(new RepesAlertNotification('budget', $message, route('activites.show', $activity)))
        );
        AuditLogger::record('budget.alert', $activity, ['rate' => $summary['rate']]);

        return true;
    }
}
