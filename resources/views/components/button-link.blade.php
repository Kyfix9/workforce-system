@props(['href', 'variant' => 'primary'])
@php
$classes = [
    'primary' => 'bg-indigo-600 text-white hover:bg-indigo-700',
    'secondary' => 'bg-white text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50',
][$variant] ?? '';
@endphp
<a href="{{ $href }}" {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-sm font-medium shadow-sm $classes"]) }}>{{ $slot }}</a>
