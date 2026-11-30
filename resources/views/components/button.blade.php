<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-full bg-[#0B2D4A] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#10406b] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#0B2D4A] focus-visible:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
