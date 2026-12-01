<?php

namespace App\Http\Controllers\Suivi;

use App\Http\Controllers\Controller;
use App\Models\Indicateur;
use App\Models\Resultat;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Module suivi-évaluation : gestion des indicateurs,
 * références, cibles et réalisations.
 */
class IndicateurController extends Controller
{
    public function index(Request $request)
    {
        $indicateurs = Indicateur::with('resultat.programme')
            ->when($request->filled('resultat_id'), fn ($q) => $q->where('resultat_id', $request->integer('resultat_id')))
            ->orderBy('label')->paginate(25)->withQueryString();

        return view('indicateurs.index', [
            'indicateurs' => $indicateurs,
            'resultats' => Resultat::with('programme')->orderBy('code')->get(),
            'canManage' => $request->user()->hasPermission('indicators.manage'),
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->hasPermission('indicators.manage'), 403);

        return view('indicateurs.form', ['indicateur' => new Indicateur, 'resultats' => Resultat::orderBy('code')->get()]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasPermission('indicators.manage'), 403);
        $indicateur = Indicateur::create($this->validateData($request));
        AuditLogger::record('indicator.created', $indicateur);

        return redirect()->route('indicateurs.index')->with('status', __('repes.ui.saved'));
    }

    public function edit(Request $request, Indicateur $indicateur)
    {
        abort_unless($request->user()->hasPermission('indicators.manage'), 403);

        return view('indicateurs.form', ['indicateur' => $indicateur, 'resultats' => Resultat::orderBy('code')->get()]);
    }

    public function update(Request $request, Indicateur $indicateur)
    {
        abort_unless($request->user()->hasPermission('indicators.manage'), 403);
        $indicateur->update($this->validateData($request));
        AuditLogger::record('indicator.updated', $indicateur);

        return redirect()->route('indicateurs.index')->with('status', __('repes.ui.saved'));
    }

    public function destroy(Request $request, Indicateur $indicateur)
    {
        abort_unless($request->user()->hasPermission('indicators.manage'), 403);
        $indicateur->delete();
        AuditLogger::record('indicator.deleted', $indicateur);

        return redirect()->route('indicateurs.index')->with('status', __('repes.ui.deleted'));
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'resultat_id' => ['required', Rule::exists('resultats', 'id')],
            'label' => ['required', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:50'],
            'baseline' => ['nullable', 'numeric', 'min:0'],
            'target' => ['required', 'numeric', 'min:0'],
            'actual' => ['nullable', 'numeric', 'min:0'],
            'frequency' => ['nullable', Rule::in(['mensuelle', 'trimestrielle', 'semestrielle', 'annuelle'])],
        ]);
    }
}
