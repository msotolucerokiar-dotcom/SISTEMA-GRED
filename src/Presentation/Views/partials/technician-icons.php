<?php
declare(strict_types=1);

if (!function_exists('techIcon')) {
    function techIcon(string $name, string $class = ''): string
    {
        $paths = [
            'terminal' => '<path d="m4 17 6-6-6-6"/><path d="M12 19h8"/>',
            'home' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21v-7h6v7"/>',
            'inbox' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 13h5l2 3h4l2-3h5"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
            'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l4 2"/>',
            'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 0 1 5 0c0 2-2.5 2-2.5 4M12 17h.01"/>',
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
            'chart' => '<path d="M4 20V11M10 20V4M16 20v-8M22 20V8"/>',
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/>',
            'arrow' => '<path d="M4 12h16m-6-6 6 6-6 6"/>',
            'back' => '<path d="M20 12H4m6 6-6-6 6-6"/>',
            'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
            'file' => '<path d="M6 3h8l4 4v14H6zM14 3v5h4M9 12h6M9 16h6"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'wrench' => '<path d="M14 7a5 5 0 0 0-6 6l-5 5 3 3 5-5a5 5 0 0 0 6-6l-3 3-3-3z"/>',
            'filter' => '<path d="M4 5h16l-6 7v6l-4 2v-8z"/>',
            'alert' => '<path d="m12 3 10 18H2zM12 9v4m0 4h.01"/>',
        ];
        $path = $paths[$name] ?? $paths['file'];
        $safeClass = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');
        return '<svg class="tech-icon ' . $safeClass . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
    }
}
