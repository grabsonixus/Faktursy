<?php

declare(strict_types=1);

use App\View;

/** @var string $appName */
/** @var string $pageTitle */
/** @var string $activeNav */
/** @var string $content */
/** @var array<string, mixed> $user */
/** @var int $unreadNotificationsCount */
/** @var list<array{type: string, message: string}> $flashes */
$flashes = $flashes ?? [];
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($pageTitle) ?> — <?= View::e($appName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/htmx.org@2.0.4" defer></script>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
<div class="min-h-screen flex pb-16 md:pb-0">
    <aside class="w-60 bg-white border-r border-slate-200 hidden md:flex flex-col shrink-0">
        <div class="h-16 px-5 flex items-center border-b border-slate-200">
            <a href="/" class="flex items-center gap-2 text-lg font-semibold tracking-tight text-slate-900">
                <span class="w-7 h-7 rounded-lg bg-blue-600 text-white text-sm font-bold flex items-center justify-center">F</span>
                <span><?= View::e($appName) ?></span>
            </a>
        </div>
        <nav class="flex-1 p-3 space-y-1 text-sm font-medium">
            <a href="/" class="flex items-center gap-2.5 px-3 py-2 rounded-lg <?= $activeNav === 'dashboard' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                Pulpit
            </a>
            <a href="/invoices" class="flex items-center gap-2.5 px-3 py-2 rounded-lg <?= $activeNav === 'invoices' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                Faktury
            </a>
            <a href="/clients" class="flex items-center gap-2.5 px-3 py-2 rounded-lg <?= $activeNav === 'clients' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                Klienci i Usługi
            </a>
            <a href="/notifications" class="flex items-center justify-between px-3 py-2 rounded-lg <?= $activeNav === 'notifications' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                <span>Powiadomienia</span>
                <?php if ($unreadNotificationsCount > 0): ?>
                    <span class="px-1.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 tabular-nums">
                        <?= View::e($unreadNotificationsCount) ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="/settings" class="flex items-center gap-2.5 px-3 py-2 rounded-lg <?= $activeNav === 'settings' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                Ustawienia
            </a>
        </nav>
        <div class="p-4 border-t border-slate-200 text-xs text-slate-500">
            <div class="font-medium text-slate-800 truncate"><?= View::e((string) ($user['name'] ?? '')) ?></div>
            <div class="truncate mb-3"><?= View::e((string) ($user['email'] ?? '')) ?></div>
            <form method="post" action="/logout">
                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                <button type="submit" class="text-slate-600 hover:text-red-600 font-medium">Wyloguj się</button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-slate-200 px-4 md:px-6 flex items-center justify-between sticky top-0 z-20">
            <h1 class="text-base md:text-lg font-semibold text-slate-900 truncate"><?= View::e($pageTitle) ?></h1>
            <div class="flex items-center gap-2.5">
                <div class="relative">
                    <button
                        type="button"
                        id="notif-bell-btn"
                        class="relative p-2 text-slate-500 hover:text-slate-900 rounded-lg hover:bg-slate-100 transition"
                        title="Powiadomienia"
                        aria-label="Powiadomienia"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        <span
                            id="notif-badge"
                            class="<?= $unreadNotificationsCount > 0 ? '' : 'hidden' ?> absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 rounded-full bg-red-600 text-white text-[11px] font-semibold flex items-center justify-center tabular-nums"
                        >
                            <?= View::e($unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount) ?>
                        </span>
                    </button>

                    <div
                        id="notif-dropdown"
                        class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden z-40"
                    ></div>
                </div>

                <a href="/invoices/new" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 transition">
                    + Nowa faktura
                </a>
            </div>
        </header>

        <main class="flex-1 p-4 md:p-6 max-w-7xl w-full mx-auto">
            <?php foreach ($flashes as $flash): ?>
                <?php $isErr = $flash['type'] === 'error'; ?>
                <div class="mb-4 rounded-xl border px-4 py-3 text-sm <?= $isErr ? 'bg-red-50 border-red-200 text-red-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
                    <?= View::e($flash['message']) ?>
                </div>
            <?php endforeach; ?>

            <?= $content ?>
        </main>
    </div>
</div>

<!-- Dolna nawigacja mobilna -->
<nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 grid grid-cols-5 text-[11px] font-medium z-30">
    <a href="/" class="py-2.5 text-center <?= $activeNav === 'dashboard' ? 'text-blue-600' : 'text-slate-600' ?>">Pulpit</a>
    <a href="/invoices" class="py-2.5 text-center <?= $activeNav === 'invoices' ? 'text-blue-600' : 'text-slate-600' ?>">Faktury</a>
    <a href="/clients" class="py-2.5 text-center <?= $activeNav === 'clients' ? 'text-blue-600' : 'text-slate-600' ?>">Klienci</a>
    <a href="/notifications" class="py-2.5 text-center <?= $activeNav === 'notifications' ? 'text-blue-600' : 'text-slate-600' ?>">Alerty</a>
    <a href="/settings" class="py-2.5 text-center <?= $activeNav === 'settings' ? 'text-blue-600' : 'text-slate-600' ?>">Ustawienia</a>
</nav>

<!-- Panel boczny podglądu PDF -->
<div id="pdf-drawer" class="hidden fixed inset-0 z-50 flex justify-end">
    <div data-close-pdf-drawer class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px]"></div>
    <div class="relative bg-white w-full max-w-3xl h-full shadow-2xl flex flex-col z-10">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <h2 id="pdf-drawer-title" class="text-sm font-semibold text-slate-900 truncate">Podgląd faktury PDF</h2>
            <div class="flex items-center gap-2">
                <a id="pdf-drawer-download" href="#" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Pobierz PDF
                </a>
                <button type="button" data-close-pdf-drawer class="px-3 py-1.5 rounded-lg bg-slate-100 text-xs font-medium text-slate-700 hover:bg-slate-200">
                    Zamknij
                </button>
            </div>
        </div>
        <iframe id="pdf-drawer-frame" src="about:blank" class="flex-1 w-full bg-slate-100" title="Podgląd PDF"></iframe>
    </div>
</div>

<script src="/assets/app.js" defer></script>
</body>
</html>
