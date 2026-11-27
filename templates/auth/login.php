<?php

declare(strict_types=1);

use App\View;

/** @var string $appName */
/** @var string|null $error */
/** @var string $email */
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logowanie — <?= View::e($appName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-sm bg-white border border-slate-200 rounded-xl shadow-sm p-6">
    <div class="mb-6">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900"><?= View::e($appName) ?></h1>
        <p class="text-sm text-slate-500 mt-1">Zaloguj się, aby zarządzać fakturami</p>
    </div>

    <?php if ($error !== null): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-3.5 py-2.5 text-sm text-red-800">
            <?= View::e($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="/login" class="space-y-4">
        <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Adres e-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                required
                autocomplete="email"
                value="<?= View::e($email) ?>"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            >
        </div>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="password" class="block text-sm font-medium text-slate-700">Hasło</label>
                <a href="/forgot-password" class="text-xs text-blue-600 hover:underline">Nie pamiętasz hasła?</a>
            </div>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            >
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 transition">
            Zaloguj się
        </button>
    </form>
</div>
</body>
</html>
