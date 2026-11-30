<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\Avancement;
use App\Models\Expense;
use App\Models\Programme;
use App\Models\User;

class DashboardService
{
    public function data(?Programme $programme = null, ?User $user = null): array
    {
        $scope = Activite::with('avancements')
            ->when($programme, fn ($q) => $q->whereHas('ptba', fn ($x) => $x->where('programme_id', $programme->id)));
        if ($user && ! $user->hasPermission('activities.update_all')) {
            $scope->where('owner_id', $user->id);
        }
        $activities = $scope->get();

        $budget = (float) $activities->sum(fn ($a) => (float) $a->budget);
        $weighted = $activities->sum(fn ($a) => $a->currentRate() * (float) $a->budget);
        $byStatus = $activities->groupBy('status')->map->count();

        $consumedByActivity = Expense::whereIn('activite_id', $activities->pluck('id')->all() ?: [0])
            ->selectRaw('activite_id, sum(amount) as total')->groupBy('activite_id')->pluck('total', 'activite_id');

        return [
            'activities_total' => $activities->count(),
            'activities_late' => (int) ($byStatus[Activite::STATUS_LATE] ?? 0),
            'activities_completed' => (int) ($byStatus[Activite::STATUS_COMPLETED] ?? 0),
            'activities_in_validation' => (int) ($byStatus[Activite::STATUS_IN_VALIDATION] ?? 0),
            'global_rate' => $budget > 0 ? round($weighted / $budget, 2) : null,
            'budget_planned' => $budget,
            'budget_consumed' => (float) $consumedByActivity->sum(),
            'by_status' => $byStatus->all(),
            'budget_by_activity' => $activities->map(fn ($a) => [
                'title' => str()->limit($a->title, 30),
                'planned' => (float) $a->budget,
                'consumed' => (float) ($consumedByActivity[$a->id] ?? 0),
                'rate' => $a->currentRate(),
            ])->sortByDesc('planned')->take(8)->values()->all(),
            'validations_pending' => Avancement::where('status', 'pending')->count(),
            'upcoming_deadlines' => $activities->filter(fn ($a) => $a->end_date->between(now(), now()->addDays(30)))->sortBy('end_date')->take(8)->values(),
        ];
    }

    public function roleView(User $user): string
    {
        if ($user->hasPermission('budget.manage') && ! $user->hasPermission('activities.update_all')) {
            return 'finance';
        }
        if ($user->hasPermission('advancements.validate') || $user->hasPermission('activities.update_all')) {
            return 'coordination';
        }
        if ($user->hasPermission('parliamentary.access') && ! $user->hasPermission('activities.read')) {
            return 'parliament';
        }

        return 'agent';
    }
}
