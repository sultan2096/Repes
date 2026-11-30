<?php

namespace App\Services;

use App\Exports\ReportArrayExport;
use App\Models\Programme;
use App\Models\Rapport;
use App\Models\ReportTemplate;
use App\Models\User;
use App\Support\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ReportService
{
    public function generate(Programme $programme, string $type, string $start, string $end, User $user): Rapport
    {
        $template = ReportTemplate::where('type', $type)->where('active', true)->first()
            ?? ReportTemplate::create(['key' => 'default-'.$type, 'name' => 'Modèle standard '.$type, 'type' => $type]);

        $programme->load(['resultats.activites.avancements', 'resultats.indicateurs']);
        $title = ($type === 'annual' ? 'Rapport annuel' : 'Rapport semestriel').' '.$programme->title;
        $data = [
            'programme' => $programme,
            'type' => $type,
            'periodStart' => $start,
            'periodEnd' => $end,
            'generatedAt' => now(),
            'title' => $title,
        ];

        $base = 'reports/'.now()->format('YmdHis').'-'.str()->slug($type.'-'.$programme->id);
        $pdfPath = $base.'.pdf';
        $excelPath = $base.'.xlsx';

        Storage::put($pdfPath, Pdf::loadView('reports.standard', $data)->output());
        Excel::store(new ReportArrayExport($programme), $excelPath);

        $report = Rapport::create([
            'programme_id' => $programme->id,
            'report_template_id' => $template->id,
            'type' => $type,
            'title' => $title,
            'period_start' => $start,
            'period_end' => $end,
            'file_pdf' => $pdfPath,
            'file_excel' => $excelPath,
            'generated_by' => $user->id,
            'generated_at' => now(),
            'metadata' => ['template' => $template->key],
        ]);

        AuditLogger::record('report.generated', $report, ['type' => $type], $user->id);

        return $report;
    }
}
