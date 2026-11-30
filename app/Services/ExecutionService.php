<?php

namespace App\Services;

use App\Models\Activite;
use App\Models\Programme;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Calcule les taux d'exécution prévu vs réalisé, par activité, résultat et période.
 *
 * Taux prévu : progression linéaire attendue entre le début et la fin de l'activité
 * (0 % avant le début, 100 % après la fin).
 * Taux réalisé : dernier avancement validé à la date considérée.
 */
class ExecutionService
{
    public function plannedRateAt(Activite $activity, CarbonImmutable $date): float
    {
        if ($date->lt($activity->start_date)) {
            return 0.0;
        }
        if ($date->gte($activity->end_date)) {
            return 100.0;
        }
        $total = $activity->start_date->diffInDays($activity->end_date);
        if ($total <= 0) {
            return 100.0;
        }

        return round($activity->start_date->diffInDays($date) / $total * 100, 2);
    }

    public function realizedRateAt(Activite $activity, CarbonImmutable $date): float
    {
        $avancement = $activity->validatedAvancements()
            ->where('validated_at', '<=', $date->endOfDay())
            ->orderByDesc('validated_at')
            ->first();

        return $avancement ? (float) $avancement->rate : 0.0;
    }

    /**
     * Ventilation par période (semestres) pour une année de PTBA.
     *
     * @return array<int, array{label: string, end: string, planned: ?float, realized: ?float, activities: array<int, array>}>
     */
    public function periods(Programme $programme, int $year): array
    {
        $activities = Activite::with('validatedAvancements')
            ->whereHas('ptba', fn ($q) => $q->where('programme_id', $programme->id)->where('year', $year))
            ->get();

        $periods = [
            ['label' => 'S1 '.$year, 'end' => CarbonImmutable::create($year, 6, 30)],
            ['label' => 'S2 '.$year, 'end' => CarbonImmutable::create($year, 12, 31)],
        ];

        return array_map(function (array $period) use ($activities) {
            $rows = $activities->map(fn (Activite $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'resultat_id' => $a->resultat_id,
                'budget' => (float) $a->budget,
                'planned' => $this->plannedRateAt($a, $period['end']),
                'realized' => $this->realizedRateAt($a, $period['end']),
            ])->all();

            return [
                'label' => $period['label'],
                'end' => $period['end']->toDateString(),
                'planned' => $this->weighted($rows, 'planned'),
                'realized' => $this->weighted($rows, 'realized'),
                'activities' => $rows,
            ];
        }, $periods);
    }

    /**
     * Ventilation par résultat à une date donnée.
     *
     * @return array<int, array{resultat_id: int, planned: ?float, realized: ?float}>
     */
    public function byResultat(Collection $activities, CarbonImmutable $date): array
    {
        return $activities->groupBy('resultat_id')->map(function (Collection $group, $resultatId) use ($date) {
            $rows = $group->map(fn (Activite $a) => [
                'budget' => (float) $a->budget,
                'planned' => $this->plannedRateAt($a, $date),
                'realized' => $this->realizedRateAt($a, $date),
            ])->all();

            return [
                'resultat_id' => (int) $resultatId,
                'planned' => $this->weighted($rows, 'planned'),
                'realized' => $this->weighted($rows, 'realized'),
            ];
        })->values()->all();
    }

    private function weighted(array $rows, string $key): ?float
    {
        $budget = array_sum(array_column($rows, 'budget'));
        if ($budget <= 0) {
            return null;
        }
        $sum = array_sum(array_map(fn ($r) => $r[$key] * $r['budget'], $rows));

        return round($sum / $budget, 2);
    }
}
