@props(['status'])

@php
    $config = match ($status) {
        'Sukses' => ['bg' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border-emerald-500/30', 'icon' => 'check'],
        'Diproses', 'Dibayar' => ['bg' => 'bg-sky-500/15 text-sky-700 dark:text-sky-400 border-sky-500/30', 'icon' => 'clock'],
        'Pending' => ['bg' => 'bg-amber-500/15 text-amber-800 dark:text-yellow-400 border-amber-500/30 dark:border-yellow-400/30', 'icon' => 'hourglass'],
        'Gagal' => ['bg' => 'bg-rose-500/15 text-rose-700 dark:text-rose-400 border-rose-500/30', 'icon' => 'x'],
        'Kedaluwarsa' => ['bg' => 'bg-zinc-500/15 text-zinc-700 dark:text-zinc-400 border-zinc-500/30', 'icon' => 'ban'],
        'Refund' => ['bg' => 'bg-purple-500/15 text-purple-700 dark:text-purple-400 border-purple-500/30', 'icon' => 'undo'],
        default => ['bg' => 'bg-zinc-500/15 text-zinc-700 dark:text-zinc-300 border-zinc-500/30', 'icon' => 'clock'],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold border {$config['bg']}"]) }}>
    @if($config['icon'] === 'check')
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
    @elseif($config['icon'] === 'clock')
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
    @elseif($config['icon'] === 'hourglass')
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 22h14"/><path d="M5 2h14"/><path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"/><path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/></svg>
    @elseif($config['icon'] === 'x')
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    @elseif($config['icon'] === 'ban')
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
    @else
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"/></svg>
    @endif
    {{ $status }}
</span>
