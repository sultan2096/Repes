<?php

namespace App\Http\Controllers\Partenaire;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Contribution;
use App\Models\User;
use App\Notifications\RepesAlertNotification;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ContributionController extends Controller
{
    /**
     * Liste : le partenaire ne voit que ses propres contributions ;
     * les examinateurs (coordinateur, admins) voient toutes les soumissions.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $canReview = $user->hasPermission('contributions.review');
        $contributions = Contribution::with('author', 'activite', 'reviewer')
            ->when(! $canReview, fn ($q) => $q->where('user_id', $user->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(15)->withQueryString();

        return view('contributions.index', compact('contributions', 'canReview'));
    }

    public function create(Request $request)
    {
        $activites = Activite::where('status', '!=', Activite::STATUS_COMPLETED)->orderBy('title')->get(['id', 'title']);

        return view('contributions.create', compact('activites'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:20000'],
            'activite_id' => ['nullable', 'exists:activites,id'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png'],
        ]);

        $contribution = new Contribution($data);
        $contribution->user_id = $request->user()->id;
        $contribution->status = Contribution::STATUS_SUBMITTED;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $contribution->attachment_path = $file->store('contributions');
            $contribution->attachment_original_name = $file->getClientOriginalName();
        }

        $contribution->save();
        AuditLogger::record('contribution.submitted', $contribution, [], $request->user()->id);

        // Notification des examinateurs (coordinateur et administrateurs).
        User::whereHas('role.permissions', fn ($q) => $q->where('code', 'contributions.review'))
            ->where('active', true)
            ->get()
            ->each(fn (User $reviewer) => $reviewer->notify(new RepesAlertNotification(
                'contribution',
                __('repes.contributions.notify_new', ['author' => $request->user()->name, 'title' => $contribution->title]),
                route('contributions.show', $contribution)
            )));

        return redirect()->route('contributions.index')->with('status', __('repes.contributions.submitted'));
    }

    public function show(Request $request, Contribution $contribution)
    {
        $this->authorizeAccess($request, $contribution);
        $contribution->load('author', 'activite', 'reviewer');

        return view('contributions.show', [
            'contribution' => $contribution,
            'canReview' => $request->user()->hasPermission('contributions.review'),
        ]);
    }

    public function downloadAttachment(Request $request, Contribution $contribution)
    {
        $this->authorizeAccess($request, $contribution);
        abort_unless($contribution->attachment_path, 404);
        AuditLogger::record('contribution.attachment_downloaded', $contribution, [], $request->user()->id);

        return Storage::download($contribution->attachment_path, $contribution->attachment_original_name);
    }

    /** Examen par le coordinateur : passage en revue, intégration ou rejet motivé. */
    public function review(Request $request, Contribution $contribution)
    {
        abort_unless($request->user()->hasPermission('contributions.review'), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in([Contribution::STATUS_UNDER_REVIEW, Contribution::STATUS_INTEGRATED, Contribution::STATUS_REJECTED])],
            'review_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($data['status'] === Contribution::STATUS_REJECTED && blank($data['review_notes'] ?? null)) {
            return back()->withErrors(['review_notes' => __('repes.contributions.reject_reason_required')]);
        }

        $contribution->update([
            'status' => $data['status'],
            'review_notes' => $data['review_notes'] ?? null,
            'reviewer_id' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        AuditLogger::record('contribution.reviewed', $contribution, ['status' => $data['status']], $request->user()->id);

        $contribution->author?->notify(new RepesAlertNotification(
            'contribution',
            __('repes.contributions.notify_reviewed', ['title' => $contribution->title, 'status' => __('repes.contributions.status.'.$data['status'])]),
            route('contributions.show', $contribution)
        ));

        return redirect()->route('contributions.show', $contribution)->with('status', __('repes.contributions.reviewed'));
    }

    private function authorizeAccess(Request $request, Contribution $contribution): void
    {
        $user = $request->user();
        abort_unless(
            $contribution->user_id === $user->id || $user->hasPermission('contributions.review'),
            403
        );
    }
}
