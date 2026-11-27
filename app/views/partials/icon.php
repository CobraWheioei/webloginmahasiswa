<?php
declare(strict_types=1);

/**
 * Renderer ikon SVG outline bergaya Lucide (lokal, tanpa ketergantungan CDN).
 */
function icon(string $name, int $size = 18, string $class = ''): string
{
    $cls = trim('ui-icon ' . $class);
    $s = (string) $size;
    $attrs = sprintf(
        'class="%s" width="%s" height="%s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"',
        e($cls),
        e($s),
        e($s)
    );

    return match ($name) {
        'mail' => "<svg {$attrs}><rect width=\"20\" height=\"16\" x=\"2\" y=\"4\" rx=\"2\"/><path d=\"m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7\"/></svg>",
        'lock' => "<svg {$attrs}><rect width=\"18\" height=\"11\" x=\"3\" y=\"11\" rx=\"2\" ry=\"2\"/><path d=\"M7 11V7a5 5 0 0 1 10 0v4\"/></svg>",
        'eye' => "<svg {$attrs}><path d=\"M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0\"/><circle cx=\"12\" cy=\"12\" r=\"3\"/></svg>",
        'eye-off' => "<svg {$attrs}><path d=\"M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49\"/><path d=\"M14.084 14.158a3 3 0 0 1-4.242-4.242\"/><path d=\"M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143\"/><path d=\"m2 2 20 20\"/></svg>",
        'check' => "<svg {$attrs} stroke-width=\"2.4\"><path d=\"M20 6 9 17l-5-5\"/></svg>",
        'arrow-right' => "<svg {$attrs}><path d=\"M5 12h14\"/><path d=\"m12 5 7 7-7 7\"/></svg>",
        'shield-check' => "<svg {$attrs}><path d=\"M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z\"/><path d=\"m9 12 2 2 4-4\"/></svg>",
        'scan' => "<svg {$attrs}><path d=\"M3 7V5a2 2 0 0 1 2-2h2\"/><path d=\"M17 3h2a2 2 0 0 1 2 2v2\"/><path d=\"M21 17v2a2 2 0 0 1-2 2h-2\"/><path d=\"M7 21H5a2 2 0 0 1-2-2v-2\"/></svg>",
        'house' => "<svg {$attrs}><path d=\"M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8\"/><path d=\"M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z\"/></svg>",
        'users' => "<svg {$attrs}><path d=\"M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2\"/><circle cx=\"9\" cy=\"7\" r=\"4\"/><path d=\"M22 21v-2a4 4 0 0 0-3-3.87\"/><path d=\"M16 3.13a4 4 0 0 1 0 7.75\"/></svg>",
        'book-open' => "<svg {$attrs}><path d=\"M12 7v14\"/><path d=\"M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z\"/></svg>",
        'bell' => "<svg {$attrs}><path d=\"M10.268 21a2 2 0 0 0 3.464 0\"/><path d=\"M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326\"/></svg>",
        'log-out' => "<svg {$attrs}><path d=\"M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4\"/><polyline points=\"16 17 21 12 16 7\"/><line x1=\"21\" x2=\"9\" y1=\"12\" y2=\"12\"/></svg>",
        'chevron-right' => "<svg {$attrs}><path d=\"m9 18 6-6-6-6\"/></svg>",
        'presentation' => "<svg {$attrs}><rect width=\"20\" height=\"14\" x=\"2\" y=\"3\" rx=\"2\"/><line x1=\"8\" x2=\"16\" y1=\"21\" y2=\"21\"/><line x1=\"12\" x2=\"12\" y1=\"17\" y2=\"21\"/></svg>",
        'id-card' => "<svg {$attrs}><rect width=\"20\" height=\"14\" x=\"2\" y=\"5\" rx=\"2\"/><path d=\"M12 10h6\"/><path d=\"M12 14h6\"/><circle cx=\"7.5\" cy=\"10.5\" r=\"1.5\"/><path d=\"M5.5 15a2.5 2.5 0 0 1 4 0\"/></svg>",
        'user-plus' => "<svg {$attrs}><path d=\"M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2\"/><circle cx=\"9\" cy=\"7\" r=\"4\"/><line x1=\"19\" x2=\"19\" y1=\"8\" y2=\"14\"/><line x1=\"22\" x2=\"16\" y1=\"11\" y2=\"11\"/></svg>",
        'menu' => "<svg {$attrs}><line x1=\"4\" x2=\"20\" y1=\"6\" y2=\"6\"/><line x1=\"4\" x2=\"20\" y1=\"12\" y2=\"12\"/><line x1=\"4\" x2=\"20\" y1=\"18\" y2=\"18\"/></svg>",
        'x' => "<svg {$attrs}><path d=\"M18 6 6 18\"/><path d=\"m6 6 12 12\"/></svg>",
        'alert-circle' => "<svg {$attrs}><circle cx=\"12\" cy=\"12\" r=\"10\"/><line x1=\"12\" x2=\"12\" y1=\"8\" y2=\"12\"/><line x1=\"12\" x2=\"12.01\" y1=\"16\" y2=\"16\"/></svg>",
        'info' => "<svg {$attrs}><circle cx=\"12\" cy=\"12\" r=\"10\"/><path d=\"M12 16v-4\"/><path d=\"M12 8h.01\"/></svg>",
        'google-g' => sprintf(
            '<svg class="%s" width="%s" height="%s" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.35 11.1H12v2.92h5.37c-.25 1.38-1.02 2.55-2.19 3.33v2.76h3.54c2.07-1.91 3.26-4.73 3.26-8.08 0-.64-.06-1.29-.18-1.93zM12 22c2.97 0 5.46-.98 7.28-2.66l-3.54-2.76c-.99.66-2.25 1.06-3.74 1.06-2.87 0-5.3-1.94-6.17-4.54H2.18v2.85A10.99 10.99 0 0 0 12 22zm-6.17-8.9A6.6 6.6 0 0 1 5.48 11c0-.73.13-1.44.35-2.1V6.05H2.18A10.99 10.99 0 0 0 1 11c0 1.78.43 3.46 1.18 4.95l3.65-2.85zM12 4.36c1.62 0 3.07.56 4.21 1.65l3.15-3.15C17.45 1.09 14.97 0 12 0 7.7 0 3.99 2.47 2.18 6.05l3.65 2.85c.87-2.6 3.3-4.54 6.17-4.54z"/></svg>',
            e($cls),
            e($s),
            e($s)
        ),
        default => "<svg {$attrs}><circle cx=\"12\" cy=\"12\" r=\"9\"/></svg>",
    };
}
