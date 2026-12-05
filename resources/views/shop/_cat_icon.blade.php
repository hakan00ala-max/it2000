{{-- Line icon for a category, picked by keywords in its slug. Decorative only. --}}
@php
    $s = strtolower($slug ?? '');
    $icon = match (true) {
        str_contains($s, 'monitor') => 'monitor',
        str_contains($s, 'keyboard') || str_contains($s, 'mouse') => 'keyboard',
        str_contains($s, 'part') || str_contains($s, 'ram') || str_contains($s, 'cpu') => 'chip',
        str_contains($s, 'access') || str_contains($s, 'head') => 'headphones',
        str_contains($s, 'home') || str_contains($s, 'appliance') => 'home',
        str_contains($s, 'game') || str_contains($s, 'entertain') => 'gamepad',
        str_contains($s, 'laptop') || str_contains($s, 'notebook') => 'laptop',
        str_contains($s, 'network') || str_contains($s, 'router') => 'wifi',
        str_contains($s, 'print') => 'printer',
        default => 'box',
    };
@endphp
<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($icon)
@case('monitor')<rect x="2.5" y="3.5" width="19" height="13" rx="2"/><path d="M8 20.5h8M12 16.5v4"/>@break
@case('keyboard')<rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M7 14h10"/>@break
@case('chip')<rect x="6" y="6" width="12" height="12" rx="1.5"/><rect x="9.5" y="9.5" width="5" height="5" rx=".5"/><path d="M9 2.5V6M15 2.5V6M9 18v3.5M15 18v3.5M2.5 9H6M2.5 15H6M18 9h3.5M18 15h3.5"/>@break
@case('headphones')<path d="M3.5 15v-3a8.5 8.5 0 0117 0v3"/><rect x="2.5" y="14" width="5" height="7" rx="1.5"/><rect x="16.5" y="14" width="5" height="7" rx="1.5"/>@break
@case('home')<path d="M3 11l9-7 9 7"/><path d="M5 9.5V20h14V9.5"/><path d="M10 20v-6h4v6"/>@break
@case('gamepad')<path d="M7 8h10a5 5 0 014.8 6.4l-.8 2.6a2.5 2.5 0 01-4.2.9L14.5 16h-5l-2.3 1.9a2.5 2.5 0 01-4.2-.9l-.8-2.6A5 5 0 017 8z"/><path d="M8 11v3M6.5 12.5h3M15.5 12h.01M17.5 13.5h.01"/>@break
@case('laptop')<rect x="4" y="4.5" width="16" height="11" rx="1.5"/><path d="M2 19.5h20"/>@break
@case('wifi')<path d="M2.5 9a14 14 0 0119 0M5.5 12.5a9.5 9.5 0 0113 0M8.5 16a5 5 0 017 0"/><path d="M12 19.5h.01"/>@break
@case('printer')<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>@break
@default<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>
@endswitch
</svg>
