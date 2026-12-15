@props(['variant' => 'compact'])

@if($variant === 'segmented')
{{-- Segmented 3-mode Theme Switcher (Drawer Mobile & Sidebar Expanded) --}}
<div class="sidebar-only-expanded mb-1.5">
    <div class="text-[8.5px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider px-1 mb-1">Tema Tampilan</div>
    <div class="grid grid-cols-3 gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-800/90 border border-slate-200/70 dark:border-slate-700" role="group" aria-label="Pilih tema tampilan">
        <button type="button" data-theme-choice="auto" onclick="window.__webAbsenTheme && window.__webAbsenTheme.setPreference('auto')"
            class="flex items-center justify-center gap-1 py-1.5 px-1 rounded-lg text-[10px] font-bold transition-colors text-slate-600 dark:text-slate-300 cursor-pointer"
            title="Otomatis gelap 18:00–06:00">
            <span class="material-symbols-outlined text-[13px]">brightness_auto</span>
            <span>Auto</span>
        </button>
        <button type="button" data-theme-choice="light" onclick="window.__webAbsenTheme && window.__webAbsenTheme.setPreference('light')"
            class="flex items-center justify-center gap-1 py-1.5 px-1 rounded-lg text-[10px] font-bold transition-colors text-slate-600 dark:text-slate-300 cursor-pointer"
            title="Tema Terang">
            <span class="material-symbols-outlined text-[13px]">light_mode</span>
            <span>Terang</span>
        </button>
        <button type="button" data-theme-choice="dark" onclick="window.__webAbsenTheme && window.__webAbsenTheme.setPreference('dark')"
            class="flex items-center justify-center gap-1 py-1.5 px-1 rounded-lg text-[10px] font-bold transition-colors text-slate-600 dark:text-slate-300 cursor-pointer"
            title="Tema Gelap">
            <span class="material-symbols-outlined text-[13px]">dark_mode</span>
            <span>Gelap</span>
        </button>
    </div>
</div>
<div class="sidebar-only-collapsed justify-center mb-1.5">
    <button type="button" data-theme-cycle-btn onclick="window.__webAbsenTheme && window.__webAbsenTheme.cycle()"
        class="w-9 h-8 rounded-lg flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-50 dark:hover:bg-slate-700 hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors cursor-pointer"
        title="Ganti Tema (Auto / Terang / Gelap)" aria-label="Ganti Tema">
        <span data-theme-icon class="material-symbols-outlined text-[16px]">brightness_auto</span>
    </button>
</div>
@else
{{-- Compact Cycle Pill (Navbar Desktop & Auth) --}}
<button type="button" data-theme-cycle-btn onclick="window.__webAbsenTheme && window.__webAbsenTheme.cycle()"
    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-100/90 hover:bg-slate-200/80 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-200 border border-slate-200/80 dark:border-slate-700 transition-colors text-xs font-semibold cursor-pointer shrink-0 focus:outline-none"
    title="Tema Otomatis (Gelap 18:00–06:00) — klik untuk ganti" aria-label="Ganti Tema Tampilan">
    <span data-theme-icon class="material-symbols-outlined text-[16px] text-emerald-700 dark:text-emerald-400">brightness_auto</span>
    <span data-theme-label class="hidden lg:inline text-[11px] font-bold tracking-tight">Auto</span>
</button>
@endif
