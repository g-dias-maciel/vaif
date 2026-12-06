@props(['name' => null])

<svg viewBox="0 0 24 24" aria-hidden="true">
    @switch($name)
        @case('grid')
            <rect x="3" y="3" width="7" height="7" rx="1.5"/>
            <rect x="14" y="3" width="7" height="7" rx="1.5"/>
            <rect x="3" y="14" width="7" height="7" rx="1.5"/>
            <rect x="14" y="14" width="7" height="7" rx="1.5"/>
            @break

        @case('calendar')
            <rect x="3" y="4.5" width="18" height="16.5" rx="2"/>
            <path d="M8 2v5M16 2v5M3 10h18"/>
            @break

        @case('chart')
            <path d="M4 20V11M10 20V4M16 20v-6M22 20H2"/>
            @break

        @case('target')
            <circle cx="12" cy="12" r="8"/>
            <circle cx="12" cy="12" r="3"/>
            <path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>
            @break

        @case('settings')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            <circle cx="9" cy="6" r="2.2"/>
            <circle cx="15" cy="12" r="2.2"/>
            <circle cx="7" cy="18" r="2.2"/>
            @break

        @case('user')
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
            <circle cx="12" cy="7" r="4"/>
            @break

        @case('users')
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13A4 4 0 0 1 16 11"/>
            @break

        @case('promo')
            <path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8Z"/>
            <circle cx="7" cy="7" r="1.5"/>
            @break

        @case('switch')
            <path d="M4 8h13l-3-3M20 16H7l3 3"/>
            @break

        @case('external')
            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
            <path d="M15 3h6v6M10 14 21 3"/>
            @break

        @case('logout')
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <path d="M16 17l5-5-5-5M21 12H9"/>
            @break

        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break

        @case('chevrons-left')
            <path d="M11 17l-5-5 5-5M18 17l-5-5 5-5"/>
            @break

        @case('chevron-left')
            <path d="M15 18l-6-6 6-6"/>
            @break

        @case('chevron-right')
            <path d="M9 18l6-6-6-6"/>
            @break

        @case('bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
            @break

        @case('bell-off')
            <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
            <path d="M18.6 13A17.9 17.9 0 0 1 18 8"/>
            <path d="M6.3 6.3A5.9 5.9 0 0 0 6 8c0 7-3 9-3 9h14"/>
            <path d="M18 8a6 6 0 0 0-9.3-5"/>
            <path d="m2 2 20 20"/>
            @break

        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break

        @case('check')
            <path d="M20 6 9 17l-5-5"/>
            @break

        @case('x')
            <path d="M18 6 6 18M6 6l12 12"/>
            @break

        @case('rotate')
            <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
            <path d="M3 3v5h5"/>
            @break

        @case('message')
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            @break

        @case('edit')
            <path d="M12 20h9"/>
            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
            @break

        @case('trash')
            <path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
            @break

        @case('list')
            <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
            @break

        @case('user-plus')
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M19 8v6M22 11h-6"/>
            @break

        @case('instagram')
            <rect x="3" y="3" width="18" height="18" rx="5"/>
            <circle cx="12" cy="12" r="4"/>
            <circle cx="17.5" cy="6.5" r="1"/>
            @break

        @case('phone')
            <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.6A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.3 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.6a16 16 0 0 0 6 6l1.1-1.1a2 2 0 0 1 2.1-.5c.9.4 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>
            @break

        @case('arrow-left')
            <path d="M19 12H5M12 19l-7-7 7-7"/>
            @break

        @case('eye')
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
            <circle cx="12" cy="12" r="3"/>
            @break

        @case('filter')
            <path d="M3 5h18M6 12h12M10 19h4"/>
            @break

        @case('download')
            <path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>
            @break

        @case('send')
            <path d="M22 2 11 13M22 2l-7 20-4-9-9-4Z"/>
            @break

        @case('copy')
            <rect x="9" y="9" width="12" height="12" rx="2"/>
            <path d="M5 15V5a2 2 0 0 1 2-2h10"/>
            @break

        @case('cash')
            <rect x="2" y="6" width="20" height="12" rx="2"/>
            <circle cx="12" cy="12" r="3"/>
            @break

        @case('more')
            <circle cx="5" cy="12" r="1.6" fill="currentColor" stroke="none"/>
            <circle cx="12" cy="12" r="1.6" fill="currentColor" stroke="none"/>
            <circle cx="19" cy="12" r="1.6" fill="currentColor" stroke="none"/>
            @break
    @endswitch
</svg>
