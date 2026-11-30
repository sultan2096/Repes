<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('repes.ui.audit_log') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <form method="GET" class="bg-white shadow sm:rounded-lg p-4 mb-6 flex flex-wrap gap-3 items-end">
                <div>
                    <x-label for="action" value="Action" />
                    <x-input id="action" name="action" value="{{ request('action') }}" class="mt-1" />
                </div>
                <div>
                    <x-label for="from" value="Du" />
                    <x-input id="from" name="from" type="date" value="{{ request('from') }}" class="mt-1" />
                </div>
                <div>
                    <x-label for="to" value="Au" />
                    <x-input id="to" name="to" type="date" value="{{ request('to') }}" class="mt-1" />
                </div>
                <x-button>{{ __('repes.ui.filter') }}</x-button>
            </form>

            <div class="bg-white shadow sm:rounded-lg p-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="py-2 pe-4">{{ __('repes.ui.date') }}</th><th class="py-2 pe-4">{{ __('repes.ui.user') }}</th><th class="py-2 pe-4">{{ __('repes.ui.action') }}</th><th class="py-2 pe-4">{{ __('repes.ui.subject') }}</th><th class="py-2 pe-4">{{ __('repes.ui.ip') }}</th><th class="py-2">{{ __('repes.ui.details') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="py-2 pe-4 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="py-2 pe-4">{{ $log->user?->email ?? 'Système/anonyme' }}</td>
                                <td class="py-2 pe-4 font-mono">{{ $log->action }}</td>
                                <td class="py-2 pe-4">{{ class_basename($log->object_type) }} {{ $log->object_id }}</td>
                                <td class="py-2 pe-4">{{ $log->ip }}</td>
                                <td class="py-2"><code class="text-xs">{{ json_encode($log->metadata, JSON_UNESCAPED_UNICODE) }}</code></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
