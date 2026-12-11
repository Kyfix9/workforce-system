@props(['status'])
@php
$styles = [
    'pending' => 'bg-amber-50 text-amber-800 ring-amber-200',
    'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'rejected' => 'bg-red-50 text-red-700 ring-red-200',
    'scheduled' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
    'superseded' => 'bg-slate-100 text-slate-600 ring-slate-200',
    'review' => 'bg-amber-50 text-amber-800 ring-amber-300',
    'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    'inactive' => 'bg-slate-100 text-slate-600 ring-slate-200',
];
$labels = ['scheduled' => 'Active', 'review' => 'Needs review'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 '.($styles[$status] ?? 'bg-slate-100 text-slate-700 ring-slate-200')]) }}>{{ $slot->isEmpty() ? ($labels[$status] ?? ucfirst($status)) : $slot }}</span>
