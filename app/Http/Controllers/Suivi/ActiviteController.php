<?php

namespace App\Http\Controllers\Suivi;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Ptba;
use App\Models\Resultat;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActiviteController extends Controller
{
    public function index(Request $request)
    {
        $activities = Activite::with(['ptba.programme', 'resultat', 'owner'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('ptba_id'), fn ($q) => $q->where('ptba_id', $request->integer('ptba_id')))
            ->latest()->paginate(20)->withQueryString();

        return view('activites.index', ['activities' => $activities, 'ptbas' => Ptba::with('programme')->get()]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->hasPermission('activities.create'), 403);

        return view('activites.form', ['activity' => new Activite] + $this->formData());
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasPermission('activities.create'), 403);
        $data = $this->validateData($request);
        $ptba = Ptba::findOrFail($data['ptba_id']);
        abort_unless($ptba->canBeModified(), 422, 'Le PTBA validé est verrouillé sans demande de changement approuvée.');

        $activity = Activite::create($data + ['status' => Activite::STATUS_PLANNED]);
        AuditLogger::record('activity.created', $activity);
        $this->notifyAssignee($activity, $request->user());

        return redirect()->route('activites.show', $activity)->with('status', 'Activité créée.');
    }

    public function show(Activite $activite)
    {
        $activite->load(['ptba.programme', 'resultat.indicateurs', 'owner', 'avancements.author', 'avancements.validator', 'avancements.attachments']);

        return view('activites.show', ['activity' => $activite]);
    }

    public function edit(Activite $activite)
    {
        $this->authorizeActivityModification(request()->user(), $activite);

        return view('activites.form', ['activity' => $activite] + $this->formData());
    }

    public function update(Request $request, Activite $activite)
    {
        $this->authorizeActivityModification($request->user(), $activite);
        abort_unless($activite->ptba->canBeModified(), 422, 'Le PTBA validé est verrouillé sans demande de changement approuvée.');
        $previousOwner = $activite->owner_id;
        $activite->update($this->validateData($request, $activite->id));
        AuditLogger::record('activity.updated', $activite);
        if ((int) $activite->owner_id !== (int) $previousOwner) {
            $this->notifyAssignee($activite, $request->user());
        }

        return redirect()->route('activites.show', $activite)->with('status', 'Activité mise à jour.');
    }

    public function destroy(Request $request, Activite $activite)
    {
        $this->authorizeActivityModification($request->user(), $activite);
        abort_unless($activite->ptba->canBeModified(), 422, 'Le PTBA validé est verrouillé.');
        $activite->delete();
        AuditLogger::record('activity.soft_deleted', $activite);

        return redirect()->route('activites.index')->with('status', 'Activité placée en corbeille.');
    }

    private function validateData(Request $request, ?int $ignore = null): array
    {
        return $request->validate([
            'ptba_id' => ['required', Rule::exists('ptba', 'id')],
            'resultat_id' => ['required', Rule::exists('resultats', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'budget' => ['required', 'numeric', 'min:0'],
            'owner_id' => ['required', Rule::exists('users', 'id')],
        ]);
    }

    private function authorizeActivityModification(User $user, Activite $activity): void
    {
        abort_unless(
            $user->hasPermission('activities.update_all') || ($user->hasPermission('activities.update_own') && $activity->owner_id === $user->id),
            403
        );
    }

    private function notifyAssignee(Activite $activity, User $actor): void
    {
        $assignee = $activity->owner;
        if (! $assignee || $assignee->id === $actor->id || ! $assignee->active) {
            return;
        }
        $assignee->notify(new \App\Notifications\RepesAlertNotification(
            'activity_assigned',
            'Nouvelle activité affectée : '.$activity->title,
            route('activites.show', $activity)
        ));
    }

    private function formData(): array
    {
        return [
            'ptbas' => Ptba::with('programme')->get(),
            'resultats' => Resultat::orderBy('code')->get(),
            'owners' => User::where('active', true)->orderBy('name')->get(),
        ];
    }
}
