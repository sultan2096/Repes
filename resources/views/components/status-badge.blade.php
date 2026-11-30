@props(['status'])
@php
$map = [
    'draft' => ['bg-slate-100 text-slate-600', __('repes.dashboard.status_planned')],
    'planned' => ['bg-slate-100 text-slate-600', __('repes.dashboard.status_planned')],
    'in_progress' => ['bg-[#128C8A]/10 text-[#128C8A]', __('repes.dashboard.status_in_progress')],
    'pending' => ['bg-[#F2C300]/20 text-[#8a6d00]', __('repes.dashboard.in_validation')],
    'in_validation' => ['bg-[#F2C300]/20 text-[#8a6d00]', __('repes.dashboard.in_validation')],
    'validated' => ['bg-emerald-100 text-emerald-700', __('repes.ui.validated')],
    'approved' => ['bg-emerald-100 text-emerald-700', __('repes.ui.approved')],
    'proposed' => ['bg-[#F2C300]/20 text-[#8a6d00]', __('repes.ui.proposed')],
    'held' => ['bg-emerald-100 text-emerald-700', __('repes.ui.held')],
    'done' => ['bg-emerald-100 text-emerald-700', __('repes.ui.done')],
    'completed' => ['bg-emerald-100 text-emerald-700', __('repes.dashboard.completed')],
    'late' => ['bg-[#E31B23]/10 text-[#E31B23]', __('repes.dashboard.late')],
    'overdue' => ['bg-[#E31B23]/10 text-[#E31B23]', __('repes.dashboard.late')],
    'rejected' => ['bg-[#E31B23]/10 text-[#E31B23]', __('repes.ui.reject')],
    'cancelled' => ['bg-slate-100 text-slate-400', __('repes.dashboard.cancelled')],
    'published' => ['bg-emerald-100 text-emerald-700', __('repes.ui.published')],
];
[$cls, $label] = $map[$status] ?? ['bg-slate-100 text-slate-600', $status];
@endphp
<span {{ $attributes->merge(['class' => 'r-badge ' . $cls]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $label }}
</span>
