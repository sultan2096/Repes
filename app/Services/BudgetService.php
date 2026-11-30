<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\BudgetLine;
use App\Models\Expense;
use App\Models\User;
use App\Notifications\RepesAlertNotification;
use App\Support\AuditLogger;
use DomainException;

class BudgetService
{
    public const ALERT_THRESHOLD = 0.9;

    public function recordExpense(User $user, array $data): Expense
    {
        if ((float) $data['amount'] <= 0) {
            throw new DomainException('Le montant doit être positif.');
        }

        $expense = Expense::create($data + ['created_by' => $user->id]);
        AuditLogger::record('expense.recorded', $expense, ['amount' => (float) $expense->amount], $user->id);
        $this->checkAlert($expense);

        return $expense;
    }

    public function summary(Activite $activity): array
    {
        $consumed = (float) Expense::where('activite_id', $activity->id)->sum('amount');
        $planned = (float) $activity->budget;

        return ['planned' => $planned, 'consumed' => $consumed, 'rate' => $planned > 0 ? round($consumed / $planned * 100, 2) : null];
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
