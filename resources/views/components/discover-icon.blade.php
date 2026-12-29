@props(['name'])
@php
    $paths = [
        'search'=>'M20 20l-4.7-4.7M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0',
        'pin'=>'M12 22S4 15 4 10a8 8 0 1 1 16 0c0 5-8 12-8 12ZM15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
        'heart'=>'M12 21 3.8 13C-2 7.1 6.2-1 12 5.8 17.8-1 26 7.1 20.2 13Z',
        'chat'=>'M4 17a9.5 9.5 0 1 1 4 3.2L2 22Z M8 12h.1m3.9 0h.1m3.9 0h.1',
        'filters'=>'M2 7h4m5 0h11M2 17h11m5 0h4M11 7a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0M18 17a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0',
        'Electronics'=>'M2 7h5l2-3h6l2 3h5v13H2ZM16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
        'Fashion & Style'=>'M8 3a4 4 0 0 0 8 0l7 4-3 5-3-2v11H7V10l-3 2-3-5Z',
        'Home & Furniture'=>'M5 10V6q0-3 3-3h8q3 0 3 3v4M3 18v-4a2.5 2.5 0 1 1 4-2v2h10v-2a2.5 2.5 0 1 1 4 2v4H3Zm2 0v3m14-3v3',
        'Sports & Outdoors'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M5 5l14 14M5 19 19 5M2 10q11 1 12 12M10 2q1 11 12 12',
        'Vehicles'=>'M2 17v-5l3-7h14l3 7v5H2ZM3 10h18M5 14h2m10 0h2M5 17v3m14-3v3',
        'Real Estate'=>'M2 11 12 2l10 9M5 9v12h14V9M10 21v-7h4v7',
        'expand'=>'M4 10V4h6M14 20h6v-6M4 4l6 6m4 4 6 6',
        'share'=>'M12 15V2m-5 5 5-5 5 5M5 11H3v10h18V11h-2',
        'flag'=>'M5 22V3c5-5 9 5 15 0v11c-6 5-10-5-15 0',
        'back'=>'M21 12H3m7-7-7 7 7 7',
        'send'=>'M21 3 3 10l8 3 3 8 7-18ZM11 13 21 3',
        'smile'=>'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0M8 10h.1m7.9 0h.1M8 15q4 5 8 0',
        'user'=>'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21v-2a8 6 0 0 1 16 0v2Z',
        'lock'=>'M5 10h14v11H5ZM8 10V7a4 4 0 0 1 8 0v3',
        'edit'=>'M3 21l1-5L17 3l4 4L8 20ZM14 6l4 4',
        'boost'=>'M14 2 4 14h7l-1 8 10-12h-7Z',
        'grid'=>'M3 3h7v7H3ZM14 3h7v7h-7ZM3 14h7v7H3ZM14 14h7v7h-7Z',
    ];
@endphp
<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $paths[$name] ?? $paths['grid'] }}"/></svg>
