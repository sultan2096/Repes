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
        $wordPath = $base.'.docx';

        Storage::put($pdfPath, Pdf::loadView('reports.standard', $data)->output());
        Excel::store(new ReportArrayExport($programme), $excelPath);
        Storage::put($wordPath, $this->buildWord($data));

        $report = Rapport::create([
            'programme_id' => $programme->id,
            'report_template_id' => $template->id,
            'type' => $type,
            'title' => $title,
            'period_start' => $start,
            'period_end' => $end,
            'file_pdf' => $pdfPath,
            'file_excel' => $excelPath,
            'file_word' => $wordPath,
            'generated_by' => $user->id,
            'generated_at' => now(),
            'metadata' => ['template' => $template->key],
        ]);

        AuditLogger::record('report.generated', $report, ['type' => $type], $user->id);

        return $report;
    }

    private function buildWord(array $data): string
    {
        $phpWord = new \PhpOffice\PhpWord\PhpWord;
        $phpWord->setDefaultFontName('Inter');
        $phpWord->setDefaultFontSize(11);
        $section = $phpWord->addSection();
        $section->addTitle($data['title'], 1);
        $section->addText('Période : '.$data['periodStart'].' au '.$data['periodEnd']);

        foreach ($data['programme']->resultats as $resultat) {
            $section->addTitle($resultat->code.' — '.$resultat->label, 2);
            $section->addText('Taux d’exécution pondéré : '.($resultat->executionRate() ?? 'N/A').' %');
            if ($resultat->indicateurs->isNotEmpty()) {
                $section->addTitle('Indicateurs', 3);
                foreach ($resultat->indicateurs as $indicateur) {
                    $section->addText($indicateur->label.' — cible : '.$indicateur->target.' '.$indicateur->unit.', réel : '.$indicateur->actual.' '.$indicateur->unit.' ('.($indicateur->achievementRate() ?? 'N/A').' %)');
                }
            }
            $section->addTitle('Activités', 3);
            foreach ($resultat->activites as $activite) {
                $section->addText($activite->title.' — '.$activite->status.' — '.$activite->currentRate().' % — échéance '.$activite->end_date->format('d/m/Y'));
            }
        }

        $temp = tempnam(sys_get_temp_dir(), 'repes-word');
        \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007')->save($temp);
        $contents = file_get_contents($temp);
        unlink($temp);

        return $contents;
    }
}
