<?php

namespace App\Http\Controllers\Suivi;

use App\Http\Controllers\Controller;
use App\Models\Programme;
use App\Models\Rapport;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index', ['reports' => Rapport::with(['programme', 'generator'])->latest()->paginate(20), 'programmes' => Programme::orderBy('title')->get()]);
    }

    public function generate(Request $request, Programme $programme, ReportService $service)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['semester', 'annual'])],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);
        $report = $service->generate($programme, $data['type'], $data['period_start'], $data['period_end'], $request->user());

        return redirect()->route('reports.index')->with('status', 'Rapport généré : '.$report->title);
    }

    public function download(Rapport $report, string $format)
    {
        abort_unless(in_array($format, ['pdf', 'excel', 'word'], true), 404);
        $path = match ($format) { 'pdf' => $report->file_pdf, 'excel' => $report->file_excel, default => $report->file_word };
        abort_unless(Storage::exists($path), 404);

        return Storage::download($path);
    }
}
