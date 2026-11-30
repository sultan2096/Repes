<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Avancement;
use App\Models\Document;
use App\Models\Indicateur;
use App\Models\Programme;
use App\Models\Ptba;
use App\Models\Rapport;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\ProgressionService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ApiController extends Controller
{
    public function issueToken(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required'], 'device' => ['nullable', 'string', 'max:80']]);
        $user = User::where('email', mb_strtolower($data['email']))->first();
        if (! $user || ! $user->active || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Identifiants invalides'], 422);
        }

        return response()->json(['token' => $user->createToken($data['device'] ?? 'api')->plainTextToken]);
    }

    public function programmes()
    {
        return Programme::with('resultats.indicateurs')->paginate(50);
    }

    public function programme(Programme $programme)
    {
        return $programme->load('resultats.indicateurs', 'ptbas');
    }

    public function ptbas()
    {
        return Ptba::with('programme')->paginate(50);
    }

    public function ptba(Ptba $ptba)
    {
        return $ptba->load('activites.owner', 'programme');
    }

    public function storePtba(Request $request)
    {
        $data = $request->validate(['programme_id' => ['required', 'exists:programmes,id'], 'year' => ['required', 'integer', 'between:2020,2100']]);

        return response()->json(Ptba::create($data), 201);
    }

    public function activites(Request $request)
    {
        return Activite::with(['resultat', 'owner', 'ptba'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->paginate(50);
    }

    public function activite(Activite $activite)
    {
        return $activite->load('avancements', 'resultat.indicateurs', 'owner');
    }

    public function storeActivite(Request $request)
    {
        $data = $this->validateActivite($request);
        $ptba = Ptba::findOrFail($data['ptba_id']);
        if (! $ptba->canBeModified()) {
            return response()->json(['message' => 'PTBA verrouillé'], 422);
        }

        return response()->json(Activite::create($data + ['status' => 'planned']), 201);
    }

    public function updateActivite(Request $request, Activite $activite)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('activities.update_all') || ($user->hasPermission('activities.update_own') && $activite->owner_id === $user->id), 403);
        if (! $activite->ptba->canBeModified()) {
            return response()->json(['message' => 'PTBA verrouillé'], 422);
        }
        $activite->update($this->validateActivite($request));

        return $activite->fresh();
    }

    public function destroyActivite(Activite $activite)
    {
        $activite->delete();

        return response()->noContent();
    }

    public function storeAvancement(Request $request, Activite $activite, ProgressionService $service)
    {
        $data = $request->validate(['rate' => ['required', 'numeric', 'between:0,100'], 'comment' => ['nullable', 'string']]);

        return response()->json($service->submit($activite, $request->user(), (float) $data['rate'], $data['comment'] ?? null), 201);
    }

    public function validateAvancement(Request $request, Avancement $avancement, ProgressionService $service)
    {
        return $service->validate($avancement, $request->user());
    }

    public function rejectAvancement(Request $request, Avancement $avancement, ProgressionService $service)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:3']]);

        return $service->reject($avancement, $request->user(), $data['rejection_reason']);
    }

    public function indicateurs()
    {
        return Indicateur::with('resultat')->paginate(100);
    }

    public function updateIndicateur(Request $request, Indicateur $indicateur)
    {
        $data = $request->validate(['actual' => ['required', 'numeric', 'min:0']]);
        $indicateur->update($data);

        return $indicateur;
    }

    public function rapports()
    {
        return Rapport::with('programme')->latest()->paginate(50);
    }

    public function generateRapport(Request $request, Programme $programme, ReportService $service)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['semester', 'annual'])],
            'period_start' => ['required', 'date'], 'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);

        return response()->json($service->generate($programme, $data['type'], $data['period_start'], $data['period_end'], $request->user()), 201);
    }

    public function documents(Request $request)
    {
        return Document::where('status', 'published')->get()
            ->filter(fn ($d) => $d->canBeReadBy($request->user()))
            ->map(fn ($d) => $d->only(['id', 'title', 'category', 'visibility', 'current_version', 'created_at']))
            ->values();
    }

    public function dashboard(Request $request, DashboardService $service)
    {
        return $service->data(user: $request->user());
    }

    private function validateActivite(Request $request): array
    {
        return $request->validate([
            'ptba_id' => ['required', 'exists:ptba,id'], 'resultat_id' => ['required', 'exists:resultats,id'],
            'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string'],
            'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'budget' => ['required', 'numeric', 'min:0'], 'owner_id' => ['required', 'exists:users,id'],
        ]);
    }
}
