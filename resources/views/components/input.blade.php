@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block min-h-11 w-full rounded-2xl border border-slate-300/80 bg-white/90 px-3.5 py-2 text-sm text-slate-900 shadow-sm shadow-slate-950/5 placeholder:text-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 disabled:cursor-not-allowed disabled:bg-slate-100']) }}>
