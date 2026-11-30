<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\Expense;
use App\Models\Programme;

class DashboardService
{
    public function data(?Programme $programme = null): array
    {
        $activities = Activite::with('avancements')
            ->when($programme, fn ($query) => $query->whereHas('ptba', fn ($q) => $q->where('programme_id', $programme->id)))
            ->get();

        $budget = (float) $activities->sum(fn ($activity) => (float) $activity->budget);
        $weighted = $activities->sum(fn ($activity) => $activity->currentRate() * (float) $activity->budget);

        return [
            'activities_total' => $activities->count(),
            'activities_late' => $activities->where('status', Activite::STATUS_LATE)->count(),
            'activities_completed' => $activities->where('status', Activite::STATUS_COMPLETED)->count(),
            'global_rate' => $budget > 0 ? round($weighted / $budget, 2) : null,
            'budget_planned' => $budget,
            'budget_consumed' => (float) Expense::sum('amount'),
            'upcoming_deadlines' => $activities->filter(fn ($activity) => $activity->end_date->between(now(), now()->addDays(30)))->sortBy('end_date')->take(8)->values(),
        ];
    }
}
