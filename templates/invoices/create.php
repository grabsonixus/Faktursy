<?php

declare(strict_types=1);

use App\View;

/** @var list<array<string, mixed>> $clients */
/** @var list<array<string, mixed>> $services */
/** @var int $selectedClientId */
/** @var int $selectedServiceId */
/** @var string $defaultGrossAmount */
/** @var string $defaultIssueDate */
/** @var string $defaultDueDate */
/** @var string $defaultInvoiceNumber */
?>
<div class="max-w-2xl mx-auto">
    <div class="mb-4">
        <a href="/invoices" class="text-sm text-slate-600 hover:text-slate-900">← Wróć do listy faktur</a>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-6">
        <h2 class="text-base font-semibold text-slate-900 mb-1">Dodaj nową fakturę</h2>
        <p class="text-xs text-slate-500 mb-5">Wybierz klienta i usługę, wprowadź dane faktury oraz opcjonalnie załącz plik PDF.</p>

        <form method="post" action="/invoices" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="inv-client" class="block text-xs font-medium text-slate-700 mb-1">Klient *</label>
                    <select id="inv-client" name="client_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">Wybierz klienta...</option>
                        <?php foreach ($clients as $c): ?>
                            <option
                                value="<?= View::e((int) $c['id']) ?>"
                                data-payment-days="<?= View::e((int) $c['default_payment_days']) ?>"
                                <?= (int) $c['id'] === $selectedClientId ? 'selected' : '' ?>
                            >
                                <?= View::e((string) $c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="inv-service" class="block text-xs font-medium text-slate-700 mb-1">Usługa (opcjonalnie)</label>
                    <select id="inv-service" name="client_service_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="0">— Bez przypisanej usługi —</option>
                        <?php foreach ($services as $srv): ?>
                            <option
                                value="<?= View::e((int) $srv['id']) ?>"
                                data-amount="<?= View::e(number_format((float) $srv['gross_amount'], 2, '.', '')) ?>"
                                <?= (int) $srv['id'] === $selectedServiceId ? 'selected' : '' ?>
                            >
                                <?= View::e((string) $srv['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="invoice_number" class="block text-xs font-medium text-slate-700 mb-1">Numer faktury *</label>
                    <input id="invoice_number" name="invoice_number" type="text" required value="<?= View::e($defaultInvoiceNumber) ?>" placeholder="np. FV/2026/11/001" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>

                <div>
                    <label for="gross_amount" class="block text-xs font-medium text-slate-700 mb-1">Kwota brutto (PLN) *</label>
                    <input id="gross_amount" name="gross_amount" type="number" step="0.01" min="0" required value="<?= View::e($defaultGrossAmount) ?>" placeholder="0.00" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="issue_date" class="block text-xs font-medium text-slate-700 mb-1">Data wystawienia *</label>
                    <input id="issue_date" name="issue_date" type="date" required value="<?= View::e($defaultIssueDate) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>

                <div>
                    <label for="due_date" class="block text-xs font-medium text-slate-700 mb-1">Termin płatności *</label>
                    <input id="due_date" name="due_date" type="date" required value="<?= View::e($defaultDueDate) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>

                <div>
                    <label for="status" class="block text-xs font-medium text-slate-700 mb-1">Status</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="unpaid">Nieopłacona</option>
                        <option value="paid">Opłacona</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="pdf_file" class="block text-xs font-medium text-slate-700 mb-1">Plik PDF faktury (max 15 MB)</label>
                <input id="pdf_file" name="pdf_file" type="file" accept="application/pdf,.pdf" class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-dashed border-slate-300 rounded-lg p-2.5">
            </div>

            <div>
                <label for="notes" class="block text-xs font-medium text-slate-700 mb-1">Notatki</label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>

            <label class="flex items-start gap-2.5 text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg p-3 cursor-pointer">
                <input type="checkbox" name="update_service_dates" value="1" checked class="mt-0.5 rounded border-slate-300 text-blue-600">
                <span>
                    <strong>Zaktualizuj terminy wybranej usługi</strong> — ustaw datę ostatniej faktury na datę wystawienia i automatycznie przesuń kolejny termin wystawienia według cyklu rozliczeniowego.
                </span>
            </label>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="/invoices" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">Anuluj</a>
                <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700">
                    Zapisz fakturę
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const clientSel = document.getElementById('inv-client');
    const serviceSel = document.getElementById('inv-service');
    const amountInput = document.getElementById('gross_amount');
    const issueInput = document.getElementById('issue_date');
    const dueInput = document.getElementById('due_date');

    const recalcDueDate = (days) => {
        if (!issueInput || !dueInput || !issueInput.value) return;
        const d = new Date(issueInput.value + 'T00:00:00');
        d.setDate(d.getDate() + Number(days || 14));
        dueInput.value = d.toISOString().slice(0, 10);
    };

    if (clientSel && serviceSel) {
        clientSel.addEventListener('change', async () => {
            const clientId = clientSel.value;
            serviceSel.innerHTML = '<option value="0">— Bez przypisanej usługi —</option>';
            if (!clientId) return;

            const selectedOpt = clientSel.options[clientSel.selectedIndex];
            if (selectedOpt && selectedOpt.dataset.paymentDays) {
                recalcDueDate(selectedOpt.dataset.paymentDays);
            }

            try {
                const res = await fetch('/api/clients/' + encodeURIComponent(clientId) + '/services', { credentials: 'same-origin' });
                if (!res.ok) return;
                const data = await res.json();
                for (const srv of data.services || []) {
                    const opt = document.createElement('option');
                    opt.value = String(srv.id);
                    opt.textContent = srv.name + (srv.is_active ? '' : ' (wstrzymana)');
                    opt.dataset.amount = Number(srv.gross_amount || 0).toFixed(2);
                    serviceSel.appendChild(opt);
                }
            } catch {
                // ignoruj
            }
        });

        serviceSel.addEventListener('change', () => {
            const opt = serviceSel.options[serviceSel.selectedIndex];
            if (opt && opt.dataset.amount && Number(opt.dataset.amount) > 0 && amountInput) {
                amountInput.value = opt.dataset.amount;
            }
        });
    }
})();
</script>
