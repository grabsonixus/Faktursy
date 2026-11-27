<?php

declare(strict_types=1);

use App\View;

/** @var string $appName */
/** @var bool $sent */
/** @var string|null $error */
$error = $error ?? null;
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset hasła — <?= View::e($appName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-sm bg-white border border-slate-200 rounded-xl shadow-sm p-6">
    <h1 class="text-xl font-semibold tracking-tight text-slate-900">Przypomnienie hasła</h1>
    <p class="text-sm text-slate-500 mt-1 mb-5">Podaj adres e-mail powiązany z kontem, aby otrzymać link do ustawienia nowego hasła.</p>

    <?php if ($error !== null): ?>
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-3.5 py-2.5 text-sm text-red-800">
            <?= View::e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($sent): ?>
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-sm text-emerald-800">
            Jeśli konto z podanym adresem istnieje, wysłaliśmy link do zresetowania hasła (ważny 60 minut).
        </div>
    <?php endif; ?>

    <form method="post" action="/forgot-password" class="space-y-4">
        <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Adres e-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                required
                autocomplete="email"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
            >
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 transition">
            Wyślij link resetujący
        </button>
    </form>

    <div class="mt-4 text-center">
        <a href="/login" class="text-xs text-slate-600 hover:text-slate-900">Wróć do logowania</a>
    </div>
</div>
</body>
</html>
