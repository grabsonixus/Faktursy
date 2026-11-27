<?php

declare(strict_types=1);

use App\Support\Format;
use App\View;

/** @var array{due_to_issue_count: int, overdue_count: int, overdue_amount: float, pending_count: int, pending_amount: float, paid_month_count: int, paid_month_amount: float} $stats */
/** @var int $daysBefore */
/** @var list<array<string, mixed>> $dueServices */
/** @var list<array<string, mixed>> $unpaidInvoices */
$today = date('Y-m-d');
?>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <a href="/clients" class="bg-white border border-slate-200 rounded-xl p-4 hover:border-amber-300 transition block">
        <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">Do wystawienia</div>
        <div class="mt-2 text-2xl font-semibold text-amber-700 tabular-nums"><?= View::e($stats['due_to_issue_count']) ?></div>
        <div class="mt-1 text-xs text-slate-500">W ciągu najbliższych <?= View::e($daysBefore) ?> dni lub zaległe</div>
    </a>
    <a href="/invoices?status=overdue" class="bg-white border border-slate-200 rounded-xl p-4 hover:border-red-300 transition block">
        <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">Po terminie płatności</div>
        <div class="mt-2 text-2xl font-semibold text-red-700 tabular-nums"><?= View::e(Format::money($stats['overdue_amount'])) ?></div>
        <div class="mt-1 text-xs text-slate-500"><?= View::e($stats['overdue_count']) ?> nieopłaconych po terminie</div>
    </a>
    <a href="/invoices?status=pending" class="bg-white border border-slate-200 rounded-xl p-4 hover:border-blue-300 transition block">
        <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">Oczekują na płatność</div>
        <div class="mt-2 text-2xl font-semibold text-blue-700 tabular-nums"><?= View::e(Format::money($stats['pending_amount'])) ?></div>
        <div class="mt-1 text-xs text-slate-500"><?= View::e($stats['pending_count']) ?> faktur w terminie</div>
    </a>
    <a href="/invoices?status=paid" class="bg-white border border-slate-200 rounded-xl p-4 hover:border-emerald-300 transition block">
        <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">Opłacone w tym miesiącu</div>
        <div class="mt-2 text-2xl font-semibold text-emerald-700 tabular-nums"><?= View::e(Format::money($stats['paid_month_amount'])) ?></div>
        <div class="mt-1 text-xs text-slate-500"><?= View::e($stats['paid_month_count']) ?> opłaconych faktur</div>
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <section class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Komu trzeba wystawić fakturę</h2>
                <p class="text-xs text-slate-500 mt-0.5">Usługi ze zbliżającym się lub przekroczonym terminem (do 14 dni)</p>
            </div>
            <a href="/clients" class="text-xs font-medium text-blue-600 hover:underline">Klienci i usługi</a>
        </div>

        <?php if ($dueServices === []): ?>
            <div class="p-6 text-sm text-slate-500">
                Brak usług ze zbliżającym się terminem wystawienia.
            </div>
        <?php else: ?>
            <ul class="divide-y divide-slate-100">
                <?php foreach ($dueServices as $srv): ?>
                    <?php
                    $badge = Format::relativeDateBadge(is_string($srv['next_invoice_date'] ?? null) ? $srv['next_invoice_date'] : null);
                    $badgeClass = match ($badge['tone']) {
                        'danger' => 'bg-red-100 text-red-800',
                        'warning' => 'bg-amber-100 text-amber-800',
                        default => 'bg-blue-100 text-blue-800',
                    };
                    ?>
                    <li class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-slate-50">
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-slate-900 truncate">
                                <a href="/invoices?client_id=<?= View::e((int) $srv['client_id']) ?>&service_id=<?= View::e((int) $srv['id']) ?>" class="hover:text-blue-600">
                                    <?= View::e((string) $srv['client_name']) ?>
                                </a>
                                <span class="text-slate-400">·</span>
                                <span class="text-slate-700"><?= View::e((string) $srv['service_name']) ?></span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500 tabular-nums">
                                <span>Termin: <strong class="text-slate-700"><?= View::e(Format::date(is_string($srv['next_invoice_date'] ?? null) ? $srv['next_invoice_date'] : null)) ?></strong></span>
                                <span class="px-2 py-0.5 rounded-full font-medium <?= $badgeClass ?>"><?= View::e($badge['label']) ?></span>
                                <?php if (!empty($srv['last_invoiced_at'])): ?>
                                    <span>Ostatnia: <?= View::e(Format::date((string) $srv['last_invoiced_at'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <span class="text-sm font-semibold text-slate-800 tabular-nums hidden sm:inline">
                                <?= View::e(Format::money((float) $srv['gross_amount'])) ?>
                            </span>
                            <a
                                href="/invoices/new?client_id=<?= View::e((int) $srv['client_id']) ?>&service_id=<?= View::e((int) $srv['id']) ?>"
                                class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-medium hover:bg-blue-700"
                            >
                                Wystaw
                            </a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Kto musi zapłacić</h2>
                <p class="text-xs text-slate-500 mt-0.5">Nieopłacone faktury posortowane według terminu płatności</p>
            </div>
            <a href="/invoices?status=unpaid" class="text-xs font-medium text-blue-600 hover:underline">Wszystkie nieopłacone</a>
        </div>

        <?php if ($unpaidInvoices === []): ?>
            <div class="p-6 text-sm text-slate-500">
                Świetnie — wszystkie wystawione faktury zostały opłacone.
            </div>
        <?php else: ?>
            <ul class="divide-y divide-slate-100">
                <?php foreach ($unpaidInvoices as $inv): ?>
                    <?php
                    $isOverdue = (string) $inv['due_date'] < $today;
                    $badge = Format::relativeDateBadge((string) $inv['due_date']);
                    ?>
                    <li class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50">
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-slate-900 truncate">
                                <?= View::e((string) $inv['client_name']) ?>
                                <span class="text-slate-400">·</span>
                                <span class="text-slate-600 tabular-nums"><?= View::e((string) $inv['invoice_number']) ?></span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500 tabular-nums">
                                <span>Termin płatności: <strong class="text-slate-700"><?= View::e(Format::date((string) $inv['due_date'])) ?></strong></span>
                                <span class="px-2 py-0.5 rounded-full font-medium <?= $isOverdue ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800' ?>">
                                    <?= $isOverdue ? View::e($badge['label']) : 'Do zapłaty (' . View::e($badge['label']) . ')' ?>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-sm font-semibold text-slate-900 tabular-nums mr-1">
                                <?= View::e(Format::money((float) $inv['gross_amount'])) ?>
                            </span>
                            <?php if (!empty($inv['pdf_path'])): ?>
                                <button
                                    type="button"
                                    onclick="window.openPdfDrawer('/invoices/<?= View::e((int) $inv['id']) ?>/pdf', '<?= View::e((string) $inv['invoice_number']) ?>')"
                                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-600 hover:bg-slate-100"
                                    title="Podgląd PDF"
                                >
                                    PDF
                                </button>
                            <?php endif; ?>
                            <form method="post" action="/invoices/<?= View::e((int) $inv['id']) ?>/toggle-status">
                                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-medium hover:bg-emerald-700">
                                    ✓ Opłacona
                                </button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
