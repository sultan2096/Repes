<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">{{ $activity->exists ? 'Modifier' : 'Créer' }} une activité</h2></x-slot>
<div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8"><form method="post" action="{{ $activity->exists ? route('activites.update',$activity) : route('activites.store') }}" class="bg-white p-6 rounded shadow grid gap-4">@csrf @if($activity->exists)@method('put')@endif
@if($errors->any())<div class="p-3 bg-red-100 rounded">{{ $errors->first() }}</div>@endif
<label>PTBA<select name="ptba_id" class="w-full border rounded p-2">@foreach($ptbas as $ptba)<option value="{{ $ptba->id }}" @selected(old('ptba_id',$activity->ptba_id ?? request('ptba_id'))==$ptba->id)>{{ $ptba->programme->title }} — {{ $ptba->year }}</option>@endforeach</select></label>
<label>Résultat<select name="resultat_id" class="w-full border rounded p-2">@foreach($resultats as $resultat)<option value="{{ $resultat->id }}" @selected(old('resultat_id',$activity->resultat_id)==$resultat->id)>{{ $resultat->code }} — {{ $resultat->label }}</option>@endforeach</select></label>
<label>Titre<input name="title" value="{{ old('title',$activity->title) }}" class="w-full border rounded p-2"></label>
<label>Description<textarea name="description" class="w-full border rounded p-2">{{ old('description',$activity->description) }}</textarea></label>
<div class="grid md:grid-cols-2 gap-4"><label>Début<input type="date" name="start_date" value="{{ old('start_date',$activity->start_date?->format('Y-m-d')) }}" class="w-full border rounded p-2"></label><label>Fin<input type="date" name="end_date" value="{{ old('end_date',$activity->end_date?->format('Y-m-d')) }}" class="w-full border rounded p-2"></label></div>
<div class="grid md:grid-cols-2 gap-4"><label>Budget<input type="number" step="0.01" name="budget" value="{{ old('budget',$activity->budget ?? 0) }}" class="w-full border rounded p-2"></label><label>Responsable<select name="owner_id" class="w-full border rounded p-2">@foreach($owners as $owner)<option value="{{ $owner->id }}" @selected(old('owner_id',$activity->owner_id)==$owner->id)>{{ $owner->name }}</option>@endforeach</select></label></div>
<button class="px-4 py-2 bg-[#0B2D4A] text-white rounded">Enregistrer</button>
</form></div></x-app-layout>
