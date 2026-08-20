<?php
session_start();
require_once 'database.php';

$isLoggedIn = isset($_SESSION['user_id']);

$themeKey = 'restaurant';
$allowedThemes = ['restaurant', 'fastfood', 'pizzeria', 'liquor', 'dark'];
try {
    $cfg = getDB()->query("SELECT visual_theme FROM system_config LIMIT 1")->fetch();
    if ($cfg && in_array($cfg['visual_theme'], $allowedThemes)) {
        $themeKey = $cfg['visual_theme'];
    }
} catch (Exception $e) {}
$themeClass = 'theme-' . $themeKey;
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bellugapp</title>
    <link rel="icon" type="image/jpeg" href="bellugapplogo.jpg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary:    'var(--color-primary,    #ea580c)',
                        secondary:  'var(--color-secondary,  #1f2937)',
                        bgMain:     'var(--color-bg-main,    #f3f4f6)',
                        surface:    'var(--color-surface,    #ffffff)',
                        textBase:   'var(--color-text-base,  #111827)',
                        borderBase: 'var(--color-border,     #e5e7eb)',
                    }
                }
            }
        }
    </script>
    <style>
        :root {
            --color-primary:   #ea580c;
            --color-secondary: #1f2937;
            --color-bg-main:   #f3f4f6;
            --color-surface:   #ffffff;
            --color-text-base: #111827;
            --color-border:    #e5e7eb;
        }

        /* ── Restaurante ────────────────────────────── */
        .theme-restaurant {
            --color-primary:   #ea580c;
            --color-secondary: #1f2937;
            --color-bg-main:   #f3f4f6;
            --color-surface:   #ffffff;
            --color-text-base: #111827;
            --color-border:    #e5e7eb;
            color: #111827;
        }

        /* ── Comida Rápida ──────────────────────────── */
        .theme-fastfood {
            --color-primary:   #dc2626;
            --color-secondary: #1e1b0a;
            --color-bg-main:   #fef3c7;
            --color-surface:   #ffffff;
            --color-text-base: #1c1917;
            --color-border:    #e7e5e4;
            color: #1c1917;
            background-image:
                repeating-linear-gradient(0deg,   transparent, transparent 39px, rgba(220,38,38,.07) 39px, rgba(220,38,38,.07) 40px),
                repeating-linear-gradient(90deg,  transparent, transparent 39px, rgba(220,38,38,.07) 39px, rgba(220,38,38,.07) 40px);
        }

        /* ── Pizzería ───────────────────────────────── */
        .theme-pizzeria {
            --color-primary:   #b91c1c;
            --color-secondary: #3b1a0a;
            --color-bg-main:   #fdf6e3;
            --color-surface:   #fffbf0;
            --color-text-base: #2d1a0e;
            --color-border:    #e8d5c0;
            color: #2d1a0e;
            background-image: repeating-linear-gradient(
                -45deg,
                transparent, transparent 20px,
                rgba(185,28,28,.05) 20px, rgba(185,28,28,.05) 21px
            );
        }

        /* ── Licorería ──────────────────────────────── */
        .theme-liquor {
            --color-primary:   #7c3aed;
            --color-secondary: #5b21b6;
            --color-bg-main:   #0d0a14;
            --color-surface:   #1a1228;
            --color-text-base: #f3f0ff;
            --color-border:    #2d2040;
            color: #f3f0ff;
            background-image:
                radial-gradient(ellipse at 20% 50%, rgba(124,58,237,.12) 0%, transparent 60%),
                radial-gradient(ellipse at 80% 20%, rgba(109,40,217,.08) 0%, transparent 50%);
        }

        /* ── Oscuro ─────────────────────────────────── */
        .theme-dark {
            --color-primary:   #3b82f6;
            --color-secondary: #1d4ed8;
            --color-bg-main:   #0f172a;
            --color-surface:   #1e2130;
            --color-text-base: #f1f5f9;
            --color-border:    #334155;
            color: #f1f5f9;
            background-image: radial-gradient(rgba(59,130,246,.08) 1px, transparent 1px);
            background-size: 32px 32px;
        }

        /* ── Base ───────────────────────────────────── */
        body {
            background-color: var(--color-bg-main);
            transition: background-color 0.3s ease;
        }
        input, select, textarea { font-size: 16px !important; }

        /* ── Overrides: temas oscuros ───────────────── */
        body.theme-dark .bg-white,
        body.theme-liquor .bg-white         { background-color: var(--color-surface) !important; }

        body.theme-dark .bg-gray-50,
        body.theme-dark .bg-gray-100        { background-color: #1a2235 !important; }
        body.theme-liquor .bg-gray-50,
        body.theme-liquor .bg-gray-100      { background-color: #160f22 !important; }

        body.theme-dark .border-gray-100,
        body.theme-dark .border-gray-200    { border-color: #2d3748 !important; }
        body.theme-liquor .border-gray-100,
        body.theme-liquor .border-gray-200  { border-color: #2d2040 !important; }

        body.theme-dark.text-gray-900,
        body.theme-dark .text-gray-900      { color: #f1f5f9 !important; }
        body.theme-dark .text-gray-800      { color: #e2e8f0 !important; }
        body.theme-dark .text-gray-700      { color: #cbd5e1 !important; }
        body.theme-dark .text-gray-600      { color: #94a3b8 !important; }
        body.theme-dark .text-gray-500      { color: #64748b !important; }
        body.theme-dark .text-gray-400      { color: #475569 !important; }

        body.theme-liquor.text-gray-900,
        body.theme-liquor .text-gray-900    { color: #f3f0ff !important; }
        body.theme-liquor .text-gray-800    { color: #ede9fe !important; }
        body.theme-liquor .text-gray-700    { color: #ddd6fe !important; }
        body.theme-liquor .text-gray-600    { color: #a78bfa !important; }
        body.theme-liquor .text-gray-500    { color: #7c5cb0 !important; }
        body.theme-liquor .text-gray-400    { color: #6d28d9 !important; }

        body.theme-dark input,
        body.theme-dark select,
        body.theme-dark textarea            { background-color: #1a2235 !important; border-color: #374151 !important; color: #f1f5f9 !important; }
        body.theme-liquor input,
        body.theme-liquor select,
        body.theme-liquor textarea          { background-color: #160f22 !important; border-color: #3a2855 !important; color: #f3f0ff !important; }

        body.theme-dark .shadow-xl          { box-shadow: 0 20px 25px -5px rgba(0,0,0,.5), 0 8px 10px -6px rgba(0,0,0,.4) !important; }
        body.theme-liquor .shadow-xl        { box-shadow: 0 20px 25px -5px rgba(0,0,0,.7), 0 8px 10px -6px rgba(0,0,0,.6) !important; }
    </style>
    <!-- HTMX -->
    <script src="https://unpkg.com/htmx.org@2.0.4"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
</head>
<body class="<?= $themeClass ?> h-screen flex flex-col font-sans antialiased bg-bgMain">

    <main id="app-content" class="flex-grow flex flex-col w-full h-full relative"
        hx-get="actions/<?= $isLoggedIn ? 'dashboard.php' : 'login/select_user.php' ?>"
        hx-trigger="load"
        hx-target="#app-content"
        hx-swap="outerHTML"
    >
        <div class="flex items-center justify-center w-full h-full">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary"></div>
        </div>
    </main>

    <div id="modal-container"></div>
</body>
</html>
