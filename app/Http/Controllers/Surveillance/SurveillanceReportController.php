<?php

namespace App\Http\Controllers\Surveillance;

use App\Http\Controllers\Controller;
use App\Models\SurveillanceReport;
use App\Services\SurveillanceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SurveillanceReportController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission('surveillance.validate'), 403);
        $status = $request->input('status');
        abort_if($status && ! in_array($status, ['pending', 'validated', 'rejected'], true), 422);

        $reports = SurveillanceReport::when($status, fn ($q) => $q->where('status', $status))
            ->latest()->paginate(20)->withQueryString();

        $mapReports = SurveillanceReport::when($status, fn ($q) => $q->where('status', $status))
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->latest()->limit(500)->get()
            ->map(fn ($r) => [
                'latitude' => (float) $r->latitude,
                'longitude' => (float) $r->longitude,
                'type' => $r->type,
                'status' => $r->status,
                'date' => $r->submitted_at?->format('d/m/Y') ?? '',
            ])->values();

        return view('surveillance.index', ['reports' => $reports, 'mapReports' => $mapReports, 'status' => $status]);
    }

    public function create() { return view('surveillance.create'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type'=>['required','string','max:80'], 'description'=>['required','string','min:10'],
            'latitude'=>['nullable','numeric','between:-90,90'], 'longitude'=>['nullable','numeric','between:-180,180'],
            'photo'=>['nullable','image','max:10240'], 'contact'=>['nullable','string','max:255'],
        ]);
        if ($request->hasFile('photo')) $data['photo_path'] = $request->file('photo')->store('surveillance');
        $data['user_id'] = $request->user()?->id;
        $data['contact_hash'] = isset($data['contact']) ? hash('sha256', $data['contact']) : null;
        unset($data['contact']);
        $report = SurveillanceReport::create($data + ['submitted_at'=>now()]);

        return $request->expectsJson()
            ? response()->json(['id'=>$report->id,'status'=>$report->status], 201)
            : redirect()->route('surveillance.create')->with('status','Signalement transmis. Il sera examiné avant publication.');
    }

    public function validateReport(Request $request, SurveillanceReport $report, SurveillanceService $service)
    {
        abort_unless($request->user()->hasPermission('surveillance.validate'), 403);
        $service->validateReport($report, $request->user(), $request->input('validation_comment'));
        return back()->with('status','Signalement validé et anonymisé.');
    }

    public function reject(Request $request, SurveillanceReport $report, SurveillanceService $service)
    {
        abort_unless($request->user()->hasPermission('surveillance.validate'), 403);
        $data = $request->validate(['validation_comment'=>['required','string','min:3']]);
        $service->reject($report, $request->user(), $data['validation_comment']);
        return back()->with('status','Signalement rejeté et anonymisé.');
    }
}
