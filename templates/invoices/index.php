<?php

declare(strict_types=1);

use App\Domain\BillingCycle;
use App\Support\Format;
use App\View;

/** @var list<array<string, mixed>> $clients */
/** @var list<array<string, mixed>> $clientServices */
/** @var int $selectedClientId */
/** @var int $selectedServiceId */
/** @var array<string, mixed>|null $selectedClient */
/** @var array<string, mixed>|null $selectedService */
/** @var string $statusFilter */
/** @var string $search */
/** @var list<array<string, mixed>> $invoices */
/** @var array{total_count: int, unpaid_count: int, unpaid_amount: float, overdue_count: int, paid_amount: float} $summary */
$today = date('Y-m-d');
?>

<!-- Pasek filtrów: Klient -> Usługa -> Status -->
<form method="get" action="/invoices" id="invoice-filter-form" class="bg-white border border-slate-200 rounded-xl p-4 mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
    <div>
        <label for="filter-client" class="block text-xs font-medium text-slate-600 mb-1">Klient</label>
        <select id="filter-client" name="client_id" onchange="document.getElementById('filter-service').value='0'; this.form.submit();" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="0">Wszyscy klienci</option>
            <?php foreach ($clients as $c): ?>
                <option value="<?= View::e((int) $c['id']) ?>" <?= (int) $c['id'] === $selectedClientId ? 'selected' : '' ?>>
                    <?= View::e((string) $c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div>
        <label for="filter-service" class="block text-xs font-medium text-slate-600 mb-1">Usługa</label>
        <select id="filter-service" name="service_id" onchange="this.form.submit();" <?= $selectedClientId <= 0 ? 'disabled' : '' ?> class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white disabled:bg-slate-100 disabled:text-slate-400">
            <option value="0"><?= $selectedClientId > 0 ? 'Wszystkie usługi klienta' : 'Najpierw wybierz klienta' ?></option>
            <?php foreach ($clientServices as $srv): ?>
                <option value="<?= View::e((int) $srv['id']) ?>" <?= (int) $srv['id'] === $selectedServiceId ? 'selected' : '' ?>>
                    <?= View::e((string) $srv['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div>
        <label for="filter-status" class="block text-xs font-medium text-slate-600 mb-1">Status płatności</label>
        <select id="filter-status" name="status" onchange="this.form.submit();" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Wszystkie</option>
            <option value="unpaid" <?= $statusFilter === 'unpaid' ? 'selected' : '' ?>>Nieopłacone</option>
            <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Po terminie</option>
            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>W terminie (do zapłaty)</option>
            <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>Opłacone</option>
        </select>
    </div>

    <div>
        <label for="filter-q" class="block text-xs font-medium text-slate-600 mb-1">Szukaj numeru / nazwy</label>
        <input id="filter-q" name="q" type="search" value="<?= View::e($search) ?>" placeholder="np. FV/2026/..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>

    <div class="flex gap-2">
        <button type="submit" class="flex-1 py-2 px-3 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
            Filtruj
        </button>
        <?php if ($selectedClientId > 0 || $statusFilter !== 'all' || $search !== ''): ?>
            <a href="/invoices" class="py-2 px-3 rounded-lg border border-slate-300 text-sm text-slate-600 hover:bg-slate-50">
                Wyczyść
            </a>
        <?php endif; ?>
    </div>
</form>

<!-- Karta kontekstowa wybranej usługi (ostatni i zbliżający się termin wystawienia) -->
<?php if ($selectedService !== null): ?>
    <?php
    $cycle = BillingCycle::tryFrom((string) $selectedService['billing_cycle']) ?? BillingCycle::Monthly;
    $nextBadge = Format::relativeDateBadge(is_string($selectedService['next_invoice_date'] ?? null) ? $selectedService['next_invoice_date'] : null);
    $badgeClass = match ($nextBadge['tone']) {
        'danger' => 'bg-red-100 text-red-800',
        'warning' => 'bg-amber-100 text-amber-800',
        'info' => 'bg-blue-100 text-blue-800',
        default => 'bg-slate-100 text-slate-700',
    };
    ?>
    <div class="bg-white border border-blue-200 rounded-xl p-5 mb-5 flex flex-wrap items-center justify-between gap-4 shadow-sm">
        <div class="space-y-1.5">
            <div class="text-xs font-semibold uppercase tracking-wide text-blue-700">
                <?= View::e((string) $selectedService['client_name']) ?> → <?= View::e((string) $selectedService['name']) ?>
                <span class="ml-1.5 px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 normal-case"><?= View::e($cycle->label()) ?></span>
            </div>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm tabular-nums">
                <div>
                    <span class="text-slate-500">Ostatnia faktura:</span>
                    <strong class="text-slate-900"><?= View::e(Format::date(is_string($selectedService['last_invoiced_at'] ?? null) ? $selectedService['last_invoiced_at'] : null)) ?></strong>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-slate-500">Zbliżający się termin wystawienia:</span>
                    <strong class="text-slate-900"><?= View::e(Format::date(is_string($selectedService['next_invoice_date'] ?? null) ? $selectedService['next_invoice_date'] : null)) ?></strong>
                    <span class="px-2 py-0.5 rounded-full text-xs font-medium <?= $badgeClass ?>"><?= View::e($nextBadge['label']) ?></span>
                </div>
                <div>
                    <span class="text-slate-500">Kwota domyślna:</span>
                    <strong class="text-slate-900"><?= View::e(Format::money((float) $selectedService['gross_amount'])) ?></strong>
                </div>
            </div>
        </div>
        <a
            href="/invoices/new?client_id=<?= View::e($selectedClientId) ?>&service_id=<?= View::e($selectedServiceId) ?>"
            class="px-4 py-2.5 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 shrink-0"
        >
            + Dodaj fakturę dla tej usługi
        </a>
    </div>
<?php elseif ($selectedClient !== null): ?>
    <div class="bg-white border border-slate-200 rounded-xl p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="text-sm">
            <span class="text-slate-500">Wybrany klient:</span>
            <a href="/clients/<?= View::e($selectedClientId) ?>" class="font-semibold text-slate-900 hover:text-blue-600"><?= View::e((string) $selectedClient['name']) ?></a>
            <span class="text-slate-400 mx-2">·</span>
            <span class="text-slate-600">Wybierz konkretną usługę powyżej, aby zobaczyć jej terminy wystawiania.</span>
        </div>
        <a href="/invoices/new?client_id=<?= View::e($selectedClientId) ?>" class="px-3.5 py-2 rounded-lg bg-blue-600 text-white text-xs font-medium hover:bg-blue-700">
            + Dodaj fakturę
        </a>
    </div>
<?php endif; ?>

<!-- Pasek podsumowania widoku -->
<div class="mb-4 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 tabular-nums">
    <div>
        Znaleziono faktur: <strong class="text-slate-900"><?= View::e($summary['total_count']) ?></strong>
    </div>
    <div class="flex flex-wrap gap-4">
        <span>Nieopłacone: <strong class="text-red-700"><?= View::e(Format::money($summary['unpaid_amount'])) ?></strong> (<?= View::e($summary['unpaid_count']) ?><?= $summary['overdue_count'] > 0 ? ', w tym ' . $summary['overdue_count'] . ' po terminie' : '' ?>)</span>
        <span>Opłacone: <strong class="text-emerald-700"><?= View::e(Format::money($summary['paid_amount'])) ?></strong></span>
    </div>
</div>

<!-- Tabela faktur -->
<div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
    <?php if ($invoices === []): ?>
        <div class="p-8 text-center text-sm text-slate-500">
            Brak faktur spełniających wybrane kryteria.
            <div class="mt-3">
                <a href="/invoices/new<?= $selectedClientId > 0 ? '?client_id=' . View::e($selectedClientId) . ($selectedServiceId > 0 ? '&service_id=' . View::e($selectedServiceId) : '') : '' ?>" class="inline-flex px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700">
                    + Dodaj pierwszą fakturę
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Numer</th>
                        <th class="px-4 py-3 text-left font-semibold">Klient i usługa</th>
                        <th class="px-4 py-3 text-left font-semibold">Wystawiono</th>
                        <th class="px-4 py-3 text-left font-semibold">Termin płatności</th>
                        <th class="px-4 py-3 text-right font-semibold">Kwota brutto</th>
                        <th class="px-4 py-3 text-left font-semibold">Status</th>
                        <th class="px-4 py-3 text-left font-semibold">PDF</th>
                        <th class="px-4 py-3 text-right font-semibold">Akcje</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($invoices as $inv): ?>
                        <?php
                        $invId = (int) $inv['id'];
                        $isPaid = (string) $inv['status'] === 'paid';
                        $isOverdue = !$isPaid && (string) $inv['due_date'] < $today;
                        $hasPdf = !empty($inv['pdf_path']);
                        ?>
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 font-medium text-slate-900 tabular-nums whitespace-nowrap">
                                <?= View::e((string) $inv['invoice_number']) ?>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900"><?= View::e((string) $inv['client_name']) ?></div>
                                <?php if (!empty($inv['service_name'])): ?>
                                    <div class="text-xs text-slate-500"><?= View::e((string) $inv['service_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-slate-600 tabular-nums whitespace-nowrap">
                                <?= View::e(Format::date((string) $inv['issue_date'])) ?>
                            </td>
                            <td class="px-4 py-3 tabular-nums whitespace-nowrap <?= $isOverdue ? 'text-red-700 font-medium' : 'text-slate-600' ?>">
                                <?= View::e(Format::date((string) $inv['due_date'])) ?>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                <?= View::e(Format::money((float) $inv['gross_amount'])) ?>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <?php if ($isPaid): ?>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">Opłacona</span>
                                <?php elseif ($isOverdue): ?>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Po terminie</span>
                                <?php else: ?>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Do zapłaty</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <?php if ($hasPdf): ?>
                                        <button
                                            type="button"
                                            onclick="window.openPdfDrawer('/invoices/<?= View::e($invId) ?>/pdf', '<?= View::e((string) $inv['invoice_number']) ?>')"
                                            class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-medium hover:bg-slate-200"
                                        >
                                            Podgląd
                                        </button>
                                        <a href="/invoices/<?= View::e($invId) ?>/pdf?download=1" class="px-2 py-1 rounded-lg border border-slate-200 text-xs text-slate-600 hover:bg-slate-50" title="Pobierz PDF">
                                            ↓
                                        </a>
                                    <?php else: ?>
                                        <form method="post" action="/invoices/<?= View::e($invId) ?>/pdf" enctype="multipart/form-data" class="inline-flex items-center">
                                            <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                                            <label class="cursor-pointer px-2.5 py-1 rounded-lg border border-dashed border-slate-300 text-xs text-slate-600 hover:border-blue-400 hover:text-blue-600">
                                                + Dodaj PDF
                                                <input type="file" name="pdf_file" accept="application/pdf,.pdf" class="hidden" onchange="this.form.submit()">
                                            </label>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <form method="post" action="/invoices/<?= View::e($invId) ?>/toggle-status">
                                        <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-medium <?= $isPaid ? 'border border-slate-300 text-slate-600 hover:bg-slate-100' : 'bg-emerald-600 text-white hover:bg-emerald-700' ?>">
                                            <?= $isPaid ? 'Cofnij' : '✓ Opłacona' ?>
                                        </button>
                                    </form>
                                    <form method="post" action="/invoices/<?= View::e($invId) ?>/delete" onsubmit="return confirm('Czy na pewno usunąć fakturę <?= View::e((string) $inv['invoice_number']) ?>?');">
                                        <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                                        <button type="submit" class="px-2 py-1 rounded-lg text-xs text-slate-400 hover:text-red-600" title="Usuń fakturę">
                                            ✕
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
