<?php

declare(strict_types=1);

use App\View;

/** @var string $appName */
/** @var string $token */
/** @var bool $tokenValid */
/** @var string|null $error */
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ustaw nowe hasło — <?= View::e($appName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-sm bg-white border border-slate-200 rounded-xl shadow-sm p-6">
    <h1 class="text-xl font-semibold tracking-tight text-slate-900">Ustaw nowe hasło</h1>

    <?php if (!$tokenValid): ?>
        <div class="mt-4 rounded-lg bg-red-50 border border-red-200 px-3.5 py-3 text-sm text-red-800">
            Link resetujący jest nieprawidłowy lub wygasł. Wygeneruj nowy link.
        </div>
        <div class="mt-4">
            <a href="/forgot-password" class="inline-block w-full text-center py-2.5 px-4 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700">
                Wyślij nowy link
            </a>
        </div>
    <?php else: ?>
        <p class="text-sm text-slate-500 mt-1 mb-5">Wprowadź nowe hasło (minimum 8 znaków).</p>

        <?php if ($error !== null): ?>
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-3.5 py-2.5 text-sm text-red-800">
                <?= View::e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="/reset-password" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
            <input type="hidden" name="token" value="<?= View::e($token) ?>">

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Nowe hasło</label>
                <input id="password" name="password" type="password" minlength="8" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="password_confirm" class="block text-sm font-medium text-slate-700 mb-1">Powtórz nowe hasło</label>
                <input id="password_confirm" name="password_confirm" type="password" minlength="8" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 transition">
                Zapisz nowe hasło
            </button>
        </form>
    <?php endif; ?>

    <div class="mt-4 text-center">
        <a href="/login" class="text-xs text-slate-600 hover:text-slate-900">Wróć do logowania</a>
    </div>
</div>
</body>
</html>
