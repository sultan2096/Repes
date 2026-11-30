<x-app-layout>
<x-slot name="header">{{ __('repes.partners.title') }}</x-slot>

<div class="space-y-6">
    @if(session('status'))<div class="r-flash" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="r-error" role="alert">{{ $errors->first() }}</div>@endif

    @if(auth()->user()->hasPermission('partners.manage'))
    <div class="r-card">
        <h3 class="font-display text-base font-bold text-[#0B2D4A]">{{ __('repes.partners.add') }}</h3>
        <form method="post" action="{{ route('partners.store') }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <div class="r-field flex-1 min-w-40">
                <label for="p-name" class="r-label">{{ __('repes.partners.name') }}</label>
                <input id="p-name" name="name" class="r-input" required>
            </div>
            <div class="r-field flex-1 min-w-40">
                <label for="p-org" class="r-label">{{ __('repes.partners.organization') }}</label>
                <input id="p-org" name="organization" class="r-input">
            </div>
            <div class="r-field flex-1 min-w-40">
                <label for="p-email" class="r-label">Email</label>
                <input id="p-email" type="email" name="email" class="r-input">
            </div>
            <button class="r-btn-primary">{{ __('repes.common.create') }}</button>
        </form>
    </div>
    @endif

    @foreach($partners as $partner)
    <div class="r-card">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="font-display text-base font-bold text-[#0B2D4A]">
                    {{ $partner->organization ?: $partner->name }}
                    @if($partner->organization)<span class="font-normal text-slate-500"> — {{ $partner->name }}</span>@endif
                </p>
                @if($partner->email)<p class="mt-1 text-xs text-slate-400">{{ $partner->email }}</p>@endif
            </div>
            <div class="flex items-center gap-3">
                @unless($partner->active)<span class="r-badge bg-[#E31B23]/10 text-[#E31B23]">{{ __('repes.partners.inactive') }}</span>@endunless
                @if($partner->active)<span class="r-badge bg-emerald-100 text-emerald-700">{{ __('repes.partners.active') }}</span>@endif
                @if(auth()->user()->hasPermission('partners.manage'))
                <form method="post" action="{{ route('partners.update',$partner) }}">
                    @csrf @method('patch')
                    <input type="hidden" name="name" value="{{ $partner->name }}">
                    <input type="hidden" name="organization" value="{{ $partner->organization }}">
                    <input type="hidden" name="email" value="{{ $partner->email }}">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-500">
                        <input type="checkbox" name="active" value="1" @checked($partner->active) onchange="this.form.submit()" class="rounded border-slate-300 text-[#128C8A] focus:ring-[#128C8A]">
                        {{ __('repes.partners.active') }}
                    </label>
                </form>
                @endif
            </div>
        </div>

        <h4 class="mt-5 text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('repes.partners.contacts') }}</h4>
        <ul class="mt-2 divide-y divide-slate-100">
            @foreach($partner->contacts as $contact)
            <li class="flex items-center justify-between gap-3 py-2 text-sm">
                <span class="text-slate-600">{{ $contact->name }}@if($contact->function) — {{ $contact->function }}@endif @if($contact->email)· {{ $contact->email }}@endif @if($contact->phone)· {{ $contact->phone }}@endif</span>
                @if(auth()->user()->hasPermission('partners.manage'))
                <form method="post" action="{{ route('partners.contacts.destroy',$contact) }}">
                    @csrf @method('delete')
                    <button class="text-xs font-semibold text-[#E31B23] hover:underline">{{ __('repes.common.delete') }}</button>
                </form>
                @endif
            </li>
            @endforeach
        </ul>

        @if(auth()->user()->hasPermission('partners.manage'))
        <form method="post" action="{{ route('partners.contacts.store',$partner) }}" class="mt-3 flex flex-wrap items-end gap-2">
            @csrf
            <input name="name" placeholder="{{ __('repes.partners.contact_name') }}" class="r-input !w-44 !py-2 text-xs" required aria-label="{{ __('repes.partners.contact_name') }}">
            <input name="function" placeholder="{{ __('repes.partners.contact_function') }}" class="r-input !w-36 !py-2 text-xs" aria-label="{{ __('repes.partners.contact_function') }}">
            <input type="email" name="email" placeholder="Email" class="r-input !w-44 !py-2 text-xs" aria-label="Email">
            <input name="phone" placeholder="{{ __('repes.partners.contact_phone') }}" class="r-input !w-32 !py-2 text-xs" aria-label="{{ __('repes.partners.contact_phone') }}">
            <button class="r-btn-ghost !px-3 !py-2 text-xs">{{ __('repes.partners.add_contact') }}</button>
        </form>
        @endif
    </div>
    @endforeach
    {{ $partners->links() }}
</div>
</x-app-layout>
