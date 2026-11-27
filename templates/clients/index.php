<?php

declare(strict_types=1);

use App\Domain\BillingCycle;
use App\Support\Format;
use App\View;

/** @var list<array<string, mixed>> $clients */
/** @var array<int, list<array<string, mixed>>> $servicesByClient */
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-4">
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900">Lista klientów (<?= View::e(count($clients)) ?>)</h2>
            </div>

            <?php if ($clients === []): ?>
                <div class="p-6 text-sm text-slate-500">
                    Nie dodano jeszcze żadnego klienta. Użyj formularza obok, aby dodać pierwszego klienta.
                </div>
            <?php else: ?>
                <ul class="divide-y divide-slate-100">
                    <?php foreach ($clients as $c): ?>
                        <?php
                        $cid = (int) $c['id'];
                        $isActive = (int) $c['is_active'] === 1;
                        $services = $servicesByClient[$cid] ?? [];
                        ?>
                        <li class="p-5 hover:bg-slate-50/70 transition <?= $isActive ? '' : 'opacity-60' ?>">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <a href="/clients/<?= View::e($cid) ?>" class="text-base font-semibold text-slate-900 hover:text-blue-600">
                                            <?= View::e((string) $c['name']) ?>
                                        </a>
                                        <?php if (!$isActive): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-200 text-slate-700">Nieaktywny</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-1 text-xs text-slate-500 flex flex-wrap gap-3">
                                        <?php if (!empty($c['tax_id'])): ?>
                                            <span class="tabular-nums">NIP: <?= View::e((string) $c['tax_id']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($c['email'])): ?>
                                            <span><?= View::e((string) $c['email']) ?></span>
                                        <?php endif; ?>
                                        <span>Domyślny termin płatności: <?= View::e((int) $c['default_payment_days']) ?> dni</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <?php if ((int) $c['unpaid_invoices_count'] > 0): ?>
                                        <a href="/invoices?client_id=<?= View::e($cid) ?>&status=unpaid" class="px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 tabular-nums">
                                            Do zapłaty: <?= View::e(Format::money((float) $c['unpaid_amount'])) ?>
                                        </a>
                                    <?php endif; ?>
                                    <a href="/invoices?client_id=<?= View::e($cid) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-white">
                                        Faktury
                                    </a>
                                    <a href="/clients/<?= View::e($cid) ?>" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-medium hover:bg-slate-800">
                                        Usługi i edycja
                                    </a>
                                </div>
                            </div>

                            <?php if ($services !== []): ?>
                                <div class="mt-3 pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <?php foreach ($services as $srv): ?>
                                        <?php
                                        $cycle = BillingCycle::tryFrom((string) $srv['billing_cycle']) ?? BillingCycle::Monthly;
                                        $badge = Format::relativeDateBadge(is_string($srv['next_invoice_date'] ?? null) ? $srv['next_invoice_date'] : null);
                                        $badgeClass = match ($badge['tone']) {
                                            'danger' => 'bg-red-100 text-red-800',
                                            'warning' => 'bg-amber-100 text-amber-800',
                                            'info' => 'bg-blue-50 text-blue-700',
                                            default => 'bg-slate-100 text-slate-600',
                                        };
                                        ?>
                                        <a
                                            href="/invoices?client_id=<?= View::e($cid) ?>&service_id=<?= View::e((int) $srv['id']) ?>"
                                            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs hover:border-blue-300 transition block"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-medium text-slate-800 truncate"><?= View::e((string) $srv['name']) ?></span>
                                                <span class="font-semibold text-slate-900 tabular-nums shrink-0"><?= View::e(Format::money((float) $srv['gross_amount'])) ?></span>
                                            </div>
                                            <div class="mt-1 flex items-center justify-between gap-2 text-[11px] text-slate-500">
                                                <span><?= View::e($cycle->label()) ?></span>
                                                <span class="px-1.5 py-0.5 rounded-full font-medium <?= $badgeClass ?> tabular-nums">
                                                    <?= View::e($srv['next_invoice_date'] ? Format::date((string) $srv['next_invoice_date']) . ' (' . $badge['label'] . ')' : 'Brak terminu') ?>
                                                </span>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <div class="bg-white border border-slate-200 rounded-xl p-5 sticky top-24">
            <h2 class="text-sm font-semibold text-slate-900 mb-4">Dodaj nowego klienta</h2>
            <form method="post" action="/clients" class="space-y-3.5">
                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">

                <div>
                    <label for="name" class="block text-xs font-medium text-slate-700 mb-1">Nazwa klienta / firmy *</label>
                    <input id="name" name="name" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="tax_id" class="block text-xs font-medium text-slate-700 mb-1">NIP (opcjonalnie)</label>
                    <input id="tax_id" name="tax_id" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="email" class="block text-xs font-medium text-slate-700 mb-1">E-mail kontaktowy</label>
                    <input id="email" name="email" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="default_payment_days" class="block text-xs font-medium text-slate-700 mb-1">Domyślny termin płatności (dni)</label>
                    <input id="default_payment_days" name="default_payment_days" type="number" min="0" max="365" value="14" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="notes" class="block text-xs font-medium text-slate-700 mb-1">Notatki</label>
                    <textarea id="notes" name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 transition">
                    + Dodaj klienta
                </button>
            </form>
        </div>
    </div>
</div>
