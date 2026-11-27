<?php

declare(strict_types=1);

use App\Support\Format;
use App\View;

/** @var list<array<string, mixed>> $notifications */
?>
<div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Centrum powiadomień</h2>
            <p class="text-xs text-slate-500 mt-0.5">Alerty o terminach wystawiania i zaległych płatnościach</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="post" action="/notifications/refresh">
                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Sprawdź terminy teraz
                </button>
            </form>
            <form method="post" action="/notifications/read-all">
                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-medium hover:bg-blue-700">
                    Oznacz wszystkie jako przeczytane
                </button>
            </form>
        </div>
    </div>

    <?php if ($notifications === []): ?>
        <div class="p-8 text-center text-sm text-slate-500">
            Brak powiadomień. Kliknij „Sprawdź terminy teraz” lub poczekaj na automatyczne sprawdzenie.
        </div>
    <?php else: ?>
        <ul class="divide-y divide-slate-100">
            <?php foreach ($notifications as $n): ?>
                <?php
                $unread = $n['read_at'] === null;
                $type = (string) $n['type'];
                $dotClass = match ($type) {
                    'payment_overdue', 'invoice_overdue_to_issue' => 'bg-red-500',
                    'invoice_due_to_issue' => 'bg-amber-500',
                    default => 'bg-blue-500',
                };
                ?>
                <li class="px-5 py-4 flex items-start justify-between gap-4 <?= $unread ? 'bg-blue-50/35' : '' ?>">
                    <a href="/notifications/<?= View::e((int) $n['id']) ?>/open" class="flex items-start gap-3 min-w-0 flex-1">
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0 <?= $unread ? $dotClass : 'bg-slate-300' ?>"></span>
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-slate-900"><?= View::e((string) $n['title']) ?></div>
                            <div class="text-sm text-slate-600 mt-0.5"><?= View::e((string) $n['message']) ?></div>
                            <div class="text-xs text-slate-400 mt-1 tabular-nums"><?= View::e(Format::dateTime((string) $n['created_at'])) ?></div>
                        </div>
                    </a>
                    <?php if ($unread): ?>
                        <form method="post" action="/notifications/<?= View::e((int) $n['id']) ?>/read" class="shrink-0">
                            <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                            <button type="submit" class="text-xs font-medium text-slate-500 hover:text-slate-900">Przeczytane</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
