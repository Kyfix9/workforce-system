@props(['label', 'value', 'tone' => 'slate', 'href' => null])
@php
$tones = ['slate' => 'text-slate-900', 'amber' => 'text-amber-600', 'emerald' => 'text-emerald-600', 'red' => 'text-red-600', 'indigo' => 'text-indigo-600'];
@endphp
<{{ $href ? 'a' : 'div' }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'block rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200'.($href ? ' hover:ring-indigo-300' : '')]) }}>
    <div class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</div>
    <div class="mt-1 text-2xl font-bold {{ $tones[$tone] ?? $tones['slate'] }}">{{ $value }}</div>
</{{ $href ? 'a' : 'div' }}>
