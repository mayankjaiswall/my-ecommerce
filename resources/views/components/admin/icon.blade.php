@props(['name', 'size' => 18])

@php
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'box' => '<path d="m12 3 8.5 4.5v9L12 21l-8.5-4.5v-9L12 3Z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9"/>',
        'folder' => '<path d="M3 6.5A1.5 1.5 0 0 1 4.5 5H9l2 2.5h8.5A1.5 1.5 0 0 1 21 9v8.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.500v-11Z"/>',
        'tag' => '<path d="M3 4v7.2a2 2 0 0 0 .6 1.4l7.8 7.8a2 2 0 0 0 2.8 0l6.2-6.2a2 2 0 0 0 0-2.8l-7.8-7.8a2 2 0 0 0-1.4-.6H4a1 1 0 0 0-1 1Z"/><circle cx="8" cy="8" r="1.3"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.500a7.500 7.500 0 0 1 15 0"/>',
        'bag' => '<path d="M5 8h14l-1 12.500H6L5 8Z"/><path d="M8.5 10V6.500a3.500 3.500 0 0 1 7 0V10"/>',
        'dollar' => '<path d="M12 3v18M16.5 6.500H10a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6H7"/>',
        'alert' => '<path d="M10.300 4.200 2.700 17.500a2 2 0 0 0 1.700 3h15.200a2 2 0 0 0 1.700-3L13.700 4.200a2 2 0 0 0-3.400 0Z"/><path d="M12 9.500v4M12 17h.01"/>',
        'check' => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500"/>',
        'bell' => '<path d="M18 9a6 6 0 0 0-12 0c0 6-2.500 7.500-2.500 7.500h17S18 15 18 9ZM10 20a2.200 2.200 0 0 0 4 0"/>',
        'moon' => '<path d="M20.500 13A8.500 8.500 0 1 1 11 3.500 7 7 0 0 0 20.500 13Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.500v2M12 19.500v2M21.500 12h-2M4.500 12h-2M18.700 5.300l-1.400 1.400M6.700 17.300l-1.400 1.400M18.700 18.700l-1.400-1.400M6.700 6.700 5.300 5.300"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'logout' => '<path d="M9 20H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4M16 16l4-4-4-4M20 12H9"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'edit' => '<path d="M4 20h4L19 9a2.800 2.800 0 0 0-4-4L4 16v4ZM13.500 6.500l4 4"/>',
        'trash' => '<path d="M4 7h16M9 7V4.500h6V7M6.500 7l1 13h9l1-13M10 11v5M14 11v5"/>',
        'pause' => '<path d="M9 6v12M15 6v12"/>',
        'play' => '<path d="M8 5.500v13l11-6.500-11-6.500Z"/>',
    ];
@endphp

<svg {{ $attributes }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] ?? '' !!}</svg>
