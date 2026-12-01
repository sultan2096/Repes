<?php

namespace App\Http\Controllers\Suivi;

use App\Http\Controllers\Controller;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\PtbaChangeRequest;
use App\Services\ExecutionService;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PtbaController extends Controller
{
    public function index()
    {
        return view('ptba.index', ['ptbas' => Ptba::with('programme')->latest('year')->paginate(20), 'programmes' => Programme::orderBy('title')->get()]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasPermission('ptba.manage'), 403);
        $data = $request->validate([
            'programme_id' => ['required', Rule::exists('programmes', 'id')],
            'year' => ['required', 'integer', 'between:2020,2100'],
        ]);
        $ptba = Ptba::create($data + ['status' => Ptba::STATUS_DRAFT]);
        AuditLogger::record('ptba.created', $ptba);

        return redirect()->route('ptba.show', $ptba)->with('status', 'PTBA créé.');
    }

    public function show(Ptba $ptba)
    {
        $ptba->load(['programme', 'activites.owner', 'activites.resultat', 'changeRequests.requester']);

        return view('ptba.show', [
            'ptba' => $ptba,
            'periods' => app(ExecutionService::class)->periods($ptba->programme, (int) $ptba->year),
        ]);
    }

    public function validatePtba(Request $request, Ptba $ptba)
    {
        abort_unless($request->user()->hasPermission('ptba.validate'), 403);
        $ptba->update(['status' => Ptba::STATUS_VALIDATED, 'validated_at' => now(), 'validated_by' => $request->user()->id]);
        AuditLogger::record('ptba.validated', $ptba);

        return back()->with('status', 'PTBA validé et verrouillé.');
    }

    public function requestChange(Request $request, Ptba $ptba)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10']]);
        $change = $ptba->changeRequests()->create($data + ['requester_id' => $request->user()->id]);
        AuditLogger::record('ptba.change_requested', $change);

        return back()->with('status', 'Demande de changement enregistrée.');
    }

    public function reviewChange(Request $request, PtbaChangeRequest $change)
    {
        abort_unless($request->user()->hasPermission('ptba.validate'), 403);
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])], 'review_comment' => ['nullable', 'string']]);
        $change->update($data + ['reviewer_id' => $request->user()->id, 'reviewed_at' => now()]);
        AuditLogger::record('ptba.change_'.$data['decision'], $change);

        return back()->with('status', 'Demande traitée.');
    }
}
