<x-app-layout>
<x-slot name="header">{{ __('repes.ui.audit_log') }}</x-slot>

<div class="space-y-6">
    <form method="GET" class="r-card flex flex-wrap items-end gap-4">
        <div class="r-field flex-1 min-w-40">
            <label for="action" class="r-label">{{ __('repes.ui.action') }}</label>
            <input id="action" name="action" value="{{ request('action') }}" class="r-input">
        </div>
        <div class="r-field w-40">
            <label for="from" class="r-label">{{ __('repes.ui.start') }}</label>
            <input id="from" name="from" type="date" value="{{ request('from') }}" class="r-input">
        </div>
        <div class="r-field w-40">
            <label for="to" class="r-label">{{ __('repes.ui.end') }}</label>
            <input id="to" name="to" type="date" value="{{ request('to') }}" class="r-input">
        </div>
        <button class="r-btn-primary">{{ __('repes.ui.filter') }}</button>
    </form>

    <div class="r-card !p-0 overflow-x-auto">
        <table class="r-table">
            <thead><tr>
                <th>{{ __('repes.ui.date') }}</th><th>{{ __('repes.ui.user') }}</th><th>{{ __('repes.ui.action') }}</th><th>{{ __('repes.ui.subject') }}</th><th>{{ __('repes.ui.ip') }}</th><th>{{ __('repes.ui.details') }}</th>
            </tr></thead>
            <tbody>
                @foreach($logs as $log)
                <tr>
                    <td class="whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $log->user?->email ?? __('repes.ui.system_anonymous') }}</td>
                    <td><span class="r-badge bg-[#0B2D4A]/5 font-mono text-[#0B2D4A]">{{ $log->action }}</span></td>
                    <td>{{ class_basename($log->object_type) }} {{ $log->object_id }}</td>
                    <td>{{ $log->ip }}</td>
                    <td><code class="text-xs text-slate-500">{{ json_encode($log->metadata, JSON_UNESCAPED_UNICODE) }}</code></td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-6 py-4">{{ $logs->links() }}</div>
    </div>
</div>
</x-app-layout>
