@props(['title' => null, 'subtitle' => null])
<section {{ $attributes->merge(['class' => 'rounded-xl bg-white shadow-sm ring-1 ring-slate-200']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-3">
            <div class="mr-auto">
                @if ($title)<h2 class="font-semibold text-slate-900">{{ $title }}</h2>@endif
                @if ($subtitle)<p class="text-xs text-slate-500">{{ $subtitle }}</p>@endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    <div class="p-4">{{ $slot }}</div>
</section>
