<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 rounded-full bg-[#E31B23] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#b91419] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#E31B23] focus-visible:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
