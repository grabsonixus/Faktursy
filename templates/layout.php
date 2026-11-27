<?php

declare(strict_types=1);

use App\View;

/** @var string $appName */
/** @var string $pageTitle */
/** @var string $activeNav */
/** @var string $content */
/** @var array<string, mixed> $user */
/** @var int $unreadNotificationsCount */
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
<div class="min-h-screen flex">
    <aside class="w-60 bg-white border-r border-slate-200 hidden md:flex flex-col">
        <div class="h-16 px-5 flex items-center border-b border-slate-200">
            <a href="/" class="text-lg font-semibold tracking-tight text-slate-900">
                <?= View::e($appName) ?>
            </a>
        </div>
        <nav class="flex-1 p-3 space-y-1 text-sm font-medium">
            <a href="/" class="flex items-center px-3 py-2 rounded-lg <?= $activeNav === 'dashboard' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                Pulpit
            </a>
            <a href="/invoices" class="flex items-center px-3 py-2 rounded-lg <?= $activeNav === 'invoices' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                Faktury
            </a>
            <a href="/clients" class="flex items-center px-3 py-2 rounded-lg <?= $activeNav === 'clients' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                Klienci i Usługi
            </a>
            <a href="/settings" class="flex items-center px-3 py-2 rounded-lg <?= $activeNav === 'settings' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-100' ?>">
                Ustawienia
            </a>
        </nav>
        <div class="p-4 border-t border-slate-200 text-xs text-slate-500">
            <div class="font-medium text-slate-700 truncate"><?= View::e((string) ($user['name'] ?? '')) ?></div>
            <div class="truncate mb-3"><?= View::e((string) ($user['email'] ?? '')) ?></div>
            <form method="post" action="/logout">
                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                <button type="submit" class="text-slate-600 hover:text-red-600 font-medium">Wyloguj się</button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
            <h1 class="text-lg font-semibold text-slate-900"><?= View::e($pageTitle) ?></h1>
            <div class="flex items-center gap-3">
                <a href="/notifications" class="relative p-2 text-slate-500 hover:text-slate-900 rounded-lg hover:bg-slate-100" title="Powiadomienia">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                    <?php if ($unreadNotificationsCount > 0): ?>
                        <span class="absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 rounded-full bg-red-600 text-white text-xs font-semibold flex items-center justify-center tabular-nums">
                            <?= View::e($unreadNotificationsCount) ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="/invoices/new" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 transition">
                    + Nowa faktura
                </a>
            </div>
        </header>

        <main class="flex-1 p-6 max-w-7xl w-full mx-auto">
            <?= $content ?>
        </main>
    </div>
</div>
</body>
</html>
