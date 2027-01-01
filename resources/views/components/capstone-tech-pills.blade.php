@props(['value' => null])

@php
    $items = \App\Models\CapstoneProject::techStackBadgeItems($value);
@endphp

@if(empty($items))
    <p class="text-xs font-semibold text-slate-400 dark:text-slate-500 mt-1">-</p>
@else
    <div class="flex flex-wrap gap-1.5 mt-2">
        @foreach($items as $item)
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 text-xs font-semibold text-slate-800 dark:text-slate-100 shadow-sm">
                @if(!empty($item['icon']))
                    <img src="{{ $item['icon'] }}"
                         alt="{{ $item['name'] }}"
                         loading="lazy"
                         decoding="async"
                         onerror="this.style.display='none'"
                         class="w-4 h-4 object-contain shrink-0 {{ !empty($item['invert_dark']) ? 'dark:invert' : '' }}">
                @endif
                <span>{{ $item['name'] }}</span>
            </span>
        @endforeach
    </div>
@endif
