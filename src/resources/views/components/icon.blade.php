@props(['name'])
<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('clock')
            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 5h3"/>
            @break
        @case('person')
            <circle cx="12" cy="7" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/>
            @break
        @case('logout')
            <path d="M10 4H4v16h6m-1-8h12m-5-5 5 5-5 5"/>
            @break
        @case('right')
            <path d="m9 6 6 6-6 6"/>
            @break
        @case('left')
            <path d="m15 6-6 6 6 6"/>
            @break
        @case('start')
            <path d="m7 4 12 8-12 8Z" fill="currentColor"/>
            @break
        @case('stop')
            <rect x="5" y="5" width="14" height="14" rx="2"/>
            @break
        @case('coffee')
            <path d="M3 10h14v5a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5Zm14 1h2a3 3 0 0 1 0 6h-2M7 3v3m6-3v3"/>
            @break
        @case('check')
            <path d="m5 12 5 5L20 7"/>
            @break
    @endswitch
</svg>
