@props(['name'])

<svg {{ $attributes->class(['interface-icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('mark')
            <path d="M3.5 9V6.5a3 3 0 0 1 3-3H9m6 0h2.5a3 3 0 0 1 3 3V9m0 6v2.5a3 3 0 0 1-3 3H15m-6 0H6.5a3 3 0 0 1-3-3V15"/>
            <path d="m8 11 4-2.3 4 2.3v4.5l-4 2.3-4-2.3zm0 0 4 2.3 4-2.3m-4 2.3v4.5"/>
            @break
        @case('search')
            <circle cx="10.75" cy="10.75" r="6.25"/><path d="m15.2 15.2 4.3 4.3"/>
            @break
        @case('found')
            <path d="M4 10h16v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2zm0 0 2.5-5h11l2.5 5m-2-5H6"/><path d="m9.2 14.9 1.9 1.9 3.8-3.8"/>
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break
        @case('activity')
            <rect x="5" y="5.5" width="14" height="15" rx="2.5"/><path d="M9 5.5V5a3 3 0 0 1 6 0v.5M9 11h6m-6 4h6"/>
            @break
        @case('profile')
            <circle cx="12" cy="8" r="3.25"/><path d="M5 20v-1.3a4.8 4.8 0 0 1 4.8-4.8h4.4a4.8 4.8 0 0 1 4.8 4.8V20"/>
            @break
        @case('bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/>
            @break
        @case('location')
            <path d="M18 10.25c0 4.65-6 8.5-6 8.5s-6-3.85-6-8.5a6 6 0 0 1 12 0Z"/><circle cx="12" cy="10" r="2"/>
            @break
        @case('photo')
            <rect x="4" y="4" width="16" height="16" rx="3"/><circle cx="9" cy="9" r="1.5"/><path d="m5 17 4.5-4 3 2.7 3.4-4.1L20 16"/>
            @break
    @endswitch
</svg>
