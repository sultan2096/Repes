<?php

namespace App\Exports;

use App\Models\Programme;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ReportArrayExport implements FromArray, WithHeadings
{
    public function __construct(private readonly Programme $programme) {}

    public function headings(): array
    {
        return ['Résultat', 'Activité', 'Responsable', 'Début', 'Fin', 'Statut', 'Budget', 'Taux validé'];
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->programme->resultats as $resultat) {
            foreach ($resultat->activites as $activite) {
                $rows[] = [
                    $resultat->code.' - '.$resultat->label,
                    $activite->title,
                    $activite->owner?->name,
                    $activite->start_date?->format('Y-m-d'),
                    $activite->end_date?->format('Y-m-d'),
                    $activite->status,
                    (float) $activite->budget,
                    $activite->currentRate(),
                ];
            }
        }

        return $rows;
    }
}
