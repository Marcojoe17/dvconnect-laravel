@php
    $icons = [
        'home' => ['M3 10.5 12 3l9 7.5', 'M5 9v12h14V9', 'M9 21v-7h6v7'],
        'room' => ['M3 18v-7h18v7', 'M3 14h18', 'M5 11V6h14v5', 'M7 11V8h4v3', 'M13 11V8h4v3', 'M3 18v3m18-3v3'],
        'people' => ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8', 'M22 21v-2a4 4 0 0 0-3-3.87', 'M16 3.13a4 4 0 0 1 0 7.75'],
        'wallet' => ['M20 8V5a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h15v12H5a3 3 0 0 1-3-3V6', 'M20 12h-4v5h4', 'M16 14.5h.01'],
        'history' => ['M3 11a9 9 0 1 1 2.8 7.1', 'M3 4v7h7', 'M12 7v5l3 2'],
        'tool' => ['M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18a2.1 2.1 0 0 0 3 3l5.3-5.3a5 5 0 0 0 6.4-6.4l-3 3-3-3 3-3Z'],
        'announcement' => ['M3 9v6h4l11 5V4L7 9H3Z', 'M7 15l2 6h4l-2-4', 'M21 9v6'],
        'receipt' => ['M6 3h12v18l-3-2-3 2-3-2-3 2V3Z', 'M9 7h6m-6 4h6m-6 4h3'],
        'chart' => ['M3 3v18h18', 'M7 16v-5m5 5V7m5 9v-9'],
        'message' => ['M21 11.5a8.5 8.5 0 0 1-8.5 8.5H5l-3 2V11.5A8.5 8.5 0 0 1 10.5 3h2a8.5 8.5 0 0 1 8.5 8.5Z', 'M7 9h10m-10 4h7'],
        'clipboard' => ['M9 4H5v17h14V4h-4', 'M9 2h6v5H9V2Z', 'M8 11h8m-8 4h5'],
        'bell' => ['M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9', 'M10 21h4'],
        'settings' => ['M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8', 'M9 3h6l1 3 3 1 2 5-2 5-3 1-1 3H9l-1-3-3-1-2-5 2-5 3-1 1-3Z'],
        'user' => ['M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10', 'M3 22v-2a7 7 0 0 1 7-7h4a7 7 0 0 1 7 7v2'],
        'arrow' => ['M4 12h16', 'm13 5 7 7-7 7'],
        'plus' => ['M12 4v16M4 12h16'],
        'check' => ['m5 12 4 4L19 6'],
        'menu' => ['M4 6h16M4 12h16M4 18h16'],
        'close' => ['m6 6 12 12M6 18 18 6'],
        'logout' => ['M9 3H4v18h5', 'M9 12h12', 'm16 7 5 5-5 5'],
        'location' => ['M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z', 'M12 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6'],
    ];
@endphp
<svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @foreach($icons[$name ?? 'home'] ?? $icons['home'] as $path)
        <path d="{{ $path }}" />
    @endforeach
</svg>
