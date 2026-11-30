<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><title>{{ $title }}</title><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#111}h1{color:#0B2D4A}table{border-collapse:collapse;width:100%;margin-top:12px}td,th{border:1px solid #999;padding:4px;text-align:left}th{background:#e6f4f3}</style></head>
<body>
<h1>{{ $title }}</h1>
<p>Période : {{ $periodStart }} au {{ $periodEnd }} — généré le {{ $generatedAt->format('d/m/Y H:i') }}</p>
@foreach ($programme->resultats as $resultat)
    <h2>{{ $resultat->code }} — {{ $resultat->label }}</h2>
    <p>Taux d’exécution pondéré : {{ $resultat->executionRate() ?? 'N/A' }} %</p>
    <h3>{{ __('repes.ui.indicators') }}</h3>
    <table><thead><tr><th>{{ __('repes.ui.indicator') }}</th><th>{{ __('repes.ui.target') }}</th><th>{{ __('repes.ui.actual') }}</th><th>{{ __('repes.ui.reached') }}</th></tr></thead><tbody>
    @foreach ($resultat->indicateurs as $indicateur)
        <tr><td>{{ $indicateur->label }}</td><td>{{ $indicateur->target }} {{ $indicateur->unit }}</td><td>{{ $indicateur->actual }} {{ $indicateur->unit }}</td><td>{{ $indicateur->achievementRate() ?? 'N/A' }} %</td></tr>
    @endforeach
    </tbody></table>
    <h3>{{ __('repes.ui.activities') }}</h3>
    <table><thead><tr><th>{{ __('repes.ui.activity') }}</th><th>{{ __('repes.ui.deadline') }}</th><th>{{ __('repes.ui.status') }}</th><th>{{ __('repes.ui.budget') }}</th><th>{{ __('repes.ui.rate') }}</th></tr></thead><tbody>
    @foreach ($resultat->activites as $activite)
        <tr><td>{{ $activite->title }}</td><td>{{ $activite->end_date->format('d/m/Y') }}</td><td>{{ $activite->status }}</td><td>{{ number_format((float) $activite->budget, 0, ',', ' ') }}</td><td>{{ $activite->currentRate() }} %</td></tr>
    @endforeach
    </tbody></table>
@endforeach
</body></html>
