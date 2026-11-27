<?php

declare(strict_types=1);

use App\Domain\BillingCycle;
use App\Support\Format;
use App\View;

/** @var array<string, mixed> $client */
/** @var list<array<string, mixed>> $services */
/** @var list<array<string, mixed>> $recentInvoices */
$clientId = (int) $client['id'];
?>
<div class="mb-4 flex items-center justify-between">
    <a href="/clients" class="text-sm text-slate-600 hover:text-slate-900">← Wróć do listy klientów</a>
    <div class="flex items-center gap-2">
        <a href="/invoices?client_id=<?= View::e($clientId) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 bg-white hover:bg-slate-50">
            Wszystkie faktury klienta
        </a>
        <a href="/invoices/new?client_id=<?= View::e($clientId) ?>" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-medium hover:bg-blue-700">
            + Nowa faktura dla klienta
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <!-- Usługi klienta -->
        <section class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-semibold text-slate-900">Usługi klienta (<?= View::e(count($services)) ?>)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Każda usługa pilnuje daty ostatniego i zbliżającego się wystawienia faktury</p>
            </div>

            <?php if ($services === []): ?>
                <div class="p-6 text-sm text-slate-500">Ten klient nie ma jeszcze przypisanych usług. Dodaj usługę poniżej.</div>
            <?php else: ?>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($services as $srv): ?>
                        <?php
                        $srvId = (int) $srv['id'];
                        $isActive = (int) $srv['is_active'] === 1;
                        $cycle = BillingCycle::tryFrom((string) $srv['billing_cycle']) ?? BillingCycle::Monthly;
                        $badge = Format::relativeDateBadge(is_string($srv['next_invoice_date'] ?? null) ? $srv['next_invoice_date'] : null);
                        ?>
                        <div class="p-5 <?= $isActive ? '' : 'opacity-60 bg-slate-50/50' ?>">
                            <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-900"><?= View::e((string) $srv['name']) ?></span>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700"><?= View::e($cycle->label()) ?></span>
                                        <?php if (!$isActive): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-200 text-slate-700">Wstrzymana</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500 flex flex-wrap gap-3 tabular-nums">
                                        <span>Kwota brutto: <strong class="text-slate-800"><?= View::e(Format::money((float) $srv['gross_amount'])) ?></strong></span>
                                        <span>Ostatnia faktura: <strong class="text-slate-800"><?= View::e(Format::date(is_string($srv['last_invoiced_at'] ?? null) ? $srv['last_invoiced_at'] : null)) ?></strong></span>
                                        <span>Następna: <strong class="text-slate-800"><?= View::e(Format::date(is_string($srv['next_invoice_date'] ?? null) ? $srv['next_invoice_date'] : null)) ?></strong> (<?= View::e($badge['label']) ?>)</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="/invoices?client_id=<?= View::e($clientId) ?>&service_id=<?= View::e($srvId) ?>" class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                        Faktury (<?= View::e((int) $srv['invoices_count']) ?>)
                                    </a>
                                    <a href="/invoices/new?client_id=<?= View::e($clientId) ?>&service_id=<?= View::e($srvId) ?>" class="px-2.5 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-medium hover:bg-blue-700">
                                        Wystaw fakturę
                                    </a>
                                    <form method="post" action="/services/<?= View::e($srvId) ?>/toggle">
                                        <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs text-slate-600 hover:bg-slate-100">
                                            <?= $isActive ? 'Wstrzymaj' : 'Wznów' ?>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <details class="text-xs">
                                <summary class="cursor-pointer text-blue-600 font-medium hover:underline">Edytuj parametry i terminy usługi</summary>
                                <form method="post" action="/services/<?= View::e($srvId) ?>/update" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 p-3.5 rounded-lg border border-slate-200">
                                    <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Nazwa usługi</label>
                                        <input name="name" type="text" required value="<?= View::e((string) $srv['name']) ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Kwota brutto (PLN)</label>
                                        <input name="gross_amount" type="number" step="0.01" min="0" value="<?= View::e((string) $srv['gross_amount']) ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm bg-white tabular-nums">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Cykl rozliczeniowy</label>
                                        <select name="billing_cycle" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm bg-white">
                                            <?php foreach (BillingCycle::cases() as $c): ?>
                                                <option value="<?= View::e($c->value) ?>" <?= $c === $cycle ? 'selected' : '' ?>><?= View::e($c->label()) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Ostatnia faktura</label>
                                        <input name="last_invoiced_at" type="date" value="<?= View::e(is_string($srv['last_invoiced_at'] ?? null) ? $srv['last_invoiced_at'] : '') ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm bg-white tabular-nums">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Następny termin wystawienia</label>
                                        <input name="next_invoice_date" type="date" value="<?= View::e(is_string($srv['next_invoice_date'] ?? null) ? $srv['next_invoice_date'] : '') ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm bg-white tabular-nums">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700 mb-1">Notatki</label>
                                        <input name="notes" type="text" value="<?= View::e(is_string($srv['notes'] ?? null) ? $srv['notes'] : '') ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm bg-white">
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end">
                                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">Zapisz usługę</button>
                                    </div>
                                </form>
                            </details>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Dodaj usługę -->
        <section class="bg-white border border-slate-200 rounded-xl p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-4">Dodaj usługę dla klienta</h2>
            <form method="post" action="/clients/<?= View::e($clientId) ?>/services" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">

                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nazwa usługi *</label>
                    <input name="name" type="text" required placeholder="np. Obsługa hostingu / Administracja stroną" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Domyślna kwota brutto (PLN)</label>
                    <input name="gross_amount" type="number" step="0.01" min="0" value="0.00" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Cykl wystawiania</label>
                    <select name="billing_cycle" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <?php foreach (BillingCycle::cases() as $c): ?>
                            <option value="<?= View::e($c->value) ?>"><?= View::e($c->label()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Ostatnio wystawiona faktura (opcjonalnie)</label>
                    <input name="last_invoiced_at" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Następny termin wystawienia</label>
                    <input name="next_invoice_date" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                    <p class="text-[11px] text-slate-500 mt-1">Jeśli puste, wyliczy się z daty ostatniej faktury i cyklu.</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Notatki</label>
                    <input name="notes" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700">
                        + Dodaj usługę
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- Edycja danych klienta -->
    <div class="space-y-6">
        <section class="bg-white border border-slate-200 rounded-xl p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-4">Dane klienta</h2>
            <form method="post" action="/clients/<?= View::e($clientId) ?>/update" class="space-y-3.5">
                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nazwa *</label>
                    <input name="name" type="text" required value="<?= View::e((string) $client['name']) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">NIP</label>
                    <input name="tax_id" type="text" value="<?= View::e(is_string($client['tax_id'] ?? null) ? $client['tax_id'] : '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">E-mail</label>
                    <input name="email" type="email" value="<?= View::e(is_string($client['email'] ?? null) ? $client['email'] : '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Domyślny termin płatności (dni)</label>
                    <input name="default_payment_days" type="number" min="0" max="365" value="<?= View::e((int) $client['default_payment_days']) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Notatki</label>
                    <textarea name="notes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><?= View::e(is_string($client['notes'] ?? null) ? $client['notes'] : '') ?></textarea>
                </div>
                <button type="submit" class="w-full py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                    Zapisz zmiany
                </button>
            </form>

            <form method="post" action="/clients/<?= View::e($clientId) ?>/toggle" class="mt-3 pt-3 border-t border-slate-100">
                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                <button type="submit" class="w-full py-2 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    <?= (int) $client['is_active'] === 1 ? 'Dezaktywuj klienta' : 'Aktywuj klienta' ?>
                </button>
            </form>
        </section>

        <section class="bg-white border border-slate-200 rounded-xl p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-3">Ostatnie faktury (<?= View::e(count($recentInvoices)) ?>)</h2>
            <?php if ($recentInvoices === []): ?>
                <p class="text-xs text-slate-500">Brak wystawionych faktur.</p>
            <?php else: ?>
                <ul class="divide-y divide-slate-100 text-xs">
                    <?php foreach (array_slice($recentInvoices, 0, 6) as $inv): ?>
                        <li class="py-2 flex items-center justify-between gap-2">
                            <div class="truncate">
                                <span class="font-medium text-slate-800 tabular-nums"><?= View::e((string) $inv['invoice_number']) ?></span>
                                <span class="text-slate-400">· <?= View::e(Format::date((string) $inv['issue_date'])) ?></span>
                            </div>
                            <span class="font-semibold tabular-nums <?= (string) $inv['status'] === 'paid' ? 'text-emerald-700' : 'text-red-700' ?>">
                                <?= View::e(Format::money((float) $inv['gross_amount'])) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
