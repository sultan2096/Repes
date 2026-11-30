<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Tableau de bord</h2></x-slot>
<div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="grid md:grid-cols-4 gap-4">
<div class="bg-white rounded shadow p-4"><div class="text-sm text-gray-500">Activités</div><div class="text-2xl font-bold">{{ $dashboard['activities_total'] }}</div></div>
<div class="bg-white rounded shadow p-4"><div class="text-sm text-gray-500">En retard</div><div class="text-2xl font-bold text-red-600">{{ $dashboard['activities_late'] }}</div></div>
<div class="bg-white rounded shadow p-4"><div class="text-sm text-gray-500">Terminées</div><div class="text-2xl font-bold text-green-700">{{ $dashboard['activities_completed'] }}</div></div>
<div class="bg-white rounded shadow p-4"><div class="text-sm text-gray-500">Taux global</div><div class="text-2xl font-bold">{{ $dashboard['global_rate'] ?? 'N/A' }} %</div></div>
</div><div class="mt-6 bg-white rounded shadow p-4"><h3 class="font-semibold">Échéances à 30 jours</h3>@forelse($dashboard['upcoming_deadlines'] as $activity)<div class="border-b py-2"><a class="text-[#128C8A]" href="{{ route('activites.show',$activity) }}">{{ $activity->title }}</a> — {{ $activity->end_date->format('d/m/Y') }}</div>@empty<p class="text-gray-500 mt-2">Aucune échéance proche.</p>@endforelse</div></div></div>
</x-app-layout>
