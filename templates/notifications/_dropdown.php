<?php

declare(strict_types=1);

use App\Support\Format;
use App\View;

/** @var list<array<string, mixed>> $notifications */
/** @var int $unreadCount */
?>
<div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between bg-slate-50">
    <span class="text-xs font-semibold uppercase tracking-wide text-slate-700">
        Powiadomienia <?= $unreadCount > 0 ? '(' . View::e($unreadCount) . ')' : '' ?>
    </span>
    <?php if ($unreadCount > 0): ?>
        <form method="post" action="/notifications/read-all">
            <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
            <button type="submit" class="text-xs font-medium text-blue-600 hover:underline">Oznacz wszystkie</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($notifications === []): ?>
    <div class="p-6 text-center text-sm text-slate-500">
        Brak powiadomień.
    </div>
<?php else: ?>
    <ul class="max-h-96 overflow-y-auto divide-y divide-slate-100">
        <?php foreach ($notifications as $n): ?>
            <?php $unread = $n['read_at'] === null; ?>
            <li>
                <a
                    href="/notifications/<?= View::e((int) $n['id']) ?>/open"
                    class="block px-4 py-3 hover:bg-slate-50 transition <?= $unread ? 'bg-blue-50/40' : '' ?>"
                >
                    <div class="flex items-start gap-2.5">
                        <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 <?= $unread ? 'bg-blue-600' : 'bg-slate-300' ?>"></span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-semibold text-slate-900"><?= View::e((string) $n['title']) ?></div>
                            <div class="text-xs text-slate-600 mt-0.5 leading-relaxed"><?= View::e((string) $n['message']) ?></div>
                            <div class="text-[11px] text-slate-400 mt-1 tabular-nums"><?= View::e(Format::dateTime((string) $n['created_at'])) ?></div>
                        </div>
                    </div>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
    <a href="/notifications" class="font-medium text-blue-600 hover:underline">Zobacz wszystkie</a>
    <a href="/settings" class="text-slate-500 hover:text-slate-800">Ustawienia</a>
</div>
