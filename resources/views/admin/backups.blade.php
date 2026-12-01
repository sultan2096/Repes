<x-app-layout>
<x-slot name="header">{{ __('repes.backups.title') }}</x-slot>

<div class="space-y-6">
    @if (session('status'))
    <div class="rounded-2xl bg-[#00853F]/10 px-5 py-3 text-sm font-semibold text-[#00853F] ring-1 ring-[#00853F]/20" role="status">{{ session('status') }}</div>
    @endif

    <x-db.card :title="__('repes.backups.title')" :action="null">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
            <p class="max-w-2xl text-sm text-slate-500">{{ __('repes.backups.intro') }}</p>
            <form method="POST" action="{{ route('admin.backups.store') }}" data-confirm="{{ __('repes.backups.confirm_create') }}">
                @csrf
                <button type="submit" class="rounded-full bg-[#0B2D4A] px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:-translate-y-0.5 hover:shadow-lg">
                    {{ __('repes.backups.create') }}
                </button>
            </form>
        </div>

        @if(empty($backups))
            <x-db.empty :message="__('repes.backups.none')" />
        @else
        <div class="overflow-x-auto">
            <table class="r-table">
                <thead>
                    <tr>
                        <th>{{ __('repes.backups.file') }}</th>
                        <th>{{ __('repes.backups.date') }}</th>
                        <th class="text-right">{{ __('repes.backups.size') }}</th>
                        <th class="text-right">{{ __('repes.ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($backups as $backup)
                    <tr>
                        <td class="font-mono text-xs font-semibold text-slate-700">{{ $backup['name'] }}</td>
                        <td class="text-sm text-slate-500">{{ $backup['date'] }}</td>
                        <td class="text-right text-sm font-semibold text-slate-700">{{ number_format($backup['size'] / 1024, 1, ',', ' ') }} Ko</td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.backups.download', $backup['name']) }}" class="rounded-full border border-[#128C8A]/30 px-4 py-1.5 text-xs font-semibold text-[#128C8A] transition hover:bg-[#128C8A]/5">{{ __('repes.ui.download') }}</a>
                                <form method="POST" action="{{ route('admin.backups.destroy', $backup['name']) }}" data-confirm="{{ __('repes.backups.confirm_delete') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-full border border-red-200 px-4 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50">{{ __('repes.ui.delete') }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </x-db.card>

    <x-db.card :title="__('repes.backups.restore_title')">
        <div class="space-y-3 text-sm text-slate-600">
            <p>{{ __('repes.backups.restore_intro') }}</p>
            <ol class="ml-4 list-decimal space-y-2">
                <li>{{ __('repes.backups.restore_step1') }}</li>
                <li><code class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs">php artisan migrate:fresh</code> — {{ __('repes.backups.restore_step2') }}</li>
                <li>{{ __('repes.backups.restore_step3') }}</li>
            </ol>
            <p class="rounded-xl bg-[#F2C300]/10 px-4 py-3 text-xs font-semibold text-[#8a6d00] ring-1 ring-[#F2C300]/30">{{ __('repes.backups.restore_warning') }}</p>
        </div>
    </x-db.card>
</div>

</x-app-layout>
