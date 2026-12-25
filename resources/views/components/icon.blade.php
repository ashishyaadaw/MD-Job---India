@props(['name', 'size' => 20, 'stroke' => 1.8])
@php
    // SVG paths migrated 1:1 from the prototype's src/components/icons.tsx.
    $paths = [
        'menu' => '<path d="M3 6h18M3 12h18M3 18h13"/>',
        'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
        'briefcase' => '<rect x="3" y="7.5" width="18" height="12.5" rx="2.5"/><path d="M8.5 7.5V6a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v1.5M3 12.5h18"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'grid' => '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/>',
        'user' => '<circle cx="12" cy="8" r="3.6"/><path d="M4.5 20c1.4-3.6 4.2-5.4 7.5-5.4s6.1 1.8 7.5 5.4"/>',
        'search' => '<circle cx="10.8" cy="10.8" r="6.3"/><path d="m15.5 15.5 4 4"/>',
        'pin' => '<path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/>',
        'shield' => '<path d="M12 3 5 6v6c0 4.4 3 7.9 7 9 4-1.1 7-4.6 7-9V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
        'check' => '<path d="m4.5 12.5 5 5 10-11"/>',
        'bookmark' => '<path d="M6 4h12v17l-6-4.2L6 21V4Z"/>',
        'share' => '<path d="M12 15V4m0 0L8.2 7.8M12 4l3.8 3.8"/><path d="M5 13v5a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-5"/>',
        'send' => '<path d="M20.5 3.5 10 14"/><path d="M20.5 3.5 14 20.5l-3.9-6.6L3.5 10l17-6.5Z"/>',
        'chevron-right' => '<path d="m9.5 5 7 7-7 7"/>',
        'chevron-left' => '<path d="m14.5 5-7 7 7 7"/>',
        'globe' => '<circle cx="12" cy="12" r="8.6"/><path d="M3.6 12h16.8M12 3.4c2.3 2.4 3.5 5.4 3.5 8.6S14.3 18.2 12 20.6c-2.3-2.4-3.5-5.4-3.5-8.6S9.7 5.8 12 3.4Z"/>',
        'building' => '<path d="M4 21V6.5L12 3l8 3.5V21"/><path d="M3 21h18M9.5 21v-4.5h5V21M8.5 9h2M13.5 9h2M8.5 12.5h2M13.5 12.5h2"/>',
        'doc' => '<path d="M6 3h7l5 5v13H6z"/><path d="M13 3v5h5M9 13h6M9 16.5h4"/>',
        'sparkle' => '<path d="M12 3.5 13.7 9l5.5 1.7-5.5 1.7L12 18l-1.7-5.6L4.8 10.7 10.3 9 12 3.5Z"/><path d="M18.5 16.5 19.2 19l2.3.8-2.3.8-.7 2.4"/>',
        'bank' => '<path d="M3.5 9.5 12 4l8.5 5.5"/><path d="M5.5 9.5v8m4-8v8m5-8v8m4-8v8M3 20.5h18"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.2 5.2l1.4 1.4M17.4 17.4l1.4 1.4M18.8 5.2l-1.4 1.4M6.6 17.4l-1.4 1.4"/>',
        'moon' => '<path d="M20 14.2A8.2 8.2 0 0 1 9.8 4 8.5 8.5 0 1 0 20 14.2Z"/>',
        'image' => '<rect x="3.5" y="4.5" width="17" height="15" rx="2.5"/><circle cx="9" cy="10" r="1.8"/><path d="m4.5 17.5 4.7-4.3 3.4 3 2.6-2.3 4.3 3.9"/>',
        'gallery' => '<rect x="6.5" y="3.5" width="14" height="13" rx="2.2"/><path d="M3.5 7.5v10a3 3 0 0 0 3 3h10"/><path d="m7.5 14 3.6-3.3 2.6 2.3 2-1.8 3.3 3"/>',
        'video' => '<rect x="3" y="5.5" width="13" height="13" rx="2.5"/><path d="m16 10.5 5-3v9l-5-3"/>',
        'play' => '<path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/>',
        'text' => '<path d="M5 5h14M5 5v2M12 5v14M9.5 19h5"/>',
        'phone' => '<path d="M6.5 3.5h3l1.5 4-2 1.5a12 12 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.5 5.7 2 2 0 0 1 6.5 3.5Z"/>',
        'warning' => '<path d="M12 4.2 21 20H3l9-15.8Z"/><path d="M12 10v4.2M12 17.3h.01"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5.3l3.3 2"/>',
        'flag' => '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
        'logout' => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 16l-4-4 4-4M6 12h10"/>',
        'edit' => '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>',
        'download' => '<path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/>',
        'lock' => '<rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
        'upload' => '<path d="M12 16V5m0 0-4 4m4-4 4 4M5 20h14"/>',
        'info' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5M12 8h.01"/>',
        'users' => '<circle cx="9" cy="8.5" r="3.2"/><path d="M3 19.5c1-3.2 3.3-4.8 6-4.8s5 1.6 6 4.8M16 5.5a3 3 0 0 1 0 6M18 14.8c1.5.6 2.6 2.1 3 4.7"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2.8v2.4M12 18.8v2.4M2.8 12h2.4M18.8 12h2.4M5.5 5.5l1.7 1.7M16.8 16.8l1.7 1.7M5.5 18.5l1.7-1.7M16.8 7.2l1.7-1.7"/>',
        'inbox' => '<path d="M3.5 13.5 6 5h12l2.5 8.5V19a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1v-5.5Z"/><path d="M3.5 13.5H8l1.5 2.5h5l1.5-2.5h4.5"/>',
        'file' => '<path d="M7 3h7l5 5v12a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'spark' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
    ];
    $filled = [
        'bookmark-filled' => '<path d="M6 3.4h12a1 1 0 0 1 1 1v17.2a1 1 0 0 1-1.58.81L12 18.6l-5.42 3.8A1 1 0 0 1 5 21.6V4.4a1 1 0 0 1 1-1Z"/>',
        'star' => '<path d="m12 3.6 2.6 5.4 5.9.8-4.3 4.1 1.1 5.9-5.3-2.9-5.3 2.9 1.1-5.9L3.5 9.8l5.9-.8L12 3.6Z"/>',
    ];
    $isFilled = array_key_exists($name, $filled);
    $svg = $isFilled ? $filled[$name] : ($paths[$name] ?? '');
@endphp
<svg {{ $attributes->merge(['aria-hidden' => 'true', 'focusable' => 'false']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24"
     @if ($isFilled) fill="currentColor" stroke-width="0" @else fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round" @endif>{!! $svg !!}</svg>
