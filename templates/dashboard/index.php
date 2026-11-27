<?php

declare(strict_types=1);
?>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white border border-slate-200 rounded-xl p-4">
        <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">Do wystawienia</div>
        <div class="mt-2 text-2xl font-semibold text-amber-700 tabular-nums">0</div>
        <div class="mt-1 text-xs text-slate-500">Zbliżający się lub przekroczony termin</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-xl p-4">
        <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">Po terminie płatności</div>
        <div class="mt-2 text-2xl font-semibold text-red-700 tabular-nums">0,00 zł</div>
        <div class="mt-1 text-xs text-slate-500">0 zaległych faktur</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-xl p-4">
        <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">Oczekują na płatność</div>
        <div class="mt-2 text-2xl font-semibold text-blue-700 tabular-nums">0,00 zł</div>
        <div class="mt-1 text-xs text-slate-500">0 faktur w terminie</div>
    </div>
    <div class="bg-white border border-slate-200 rounded-xl p-4">
        <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">Opłacone w tym miesiącu</div>
        <div class="mt-2 text-2xl font-semibold text-emerald-700 tabular-nums">0,00 zł</div>
        <div class="mt-1 text-xs text-slate-500">0 opłaconych faktur</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <section class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Komu trzeba wystawić fakturę</h2>
            <a href="/clients" class="text-xs font-medium text-blue-600 hover:underline">Zarządzaj usługami</a>
        </div>
        <div class="p-6 text-sm text-slate-500">
            Brak usług ze zbliżającym się terminem wystawienia.
        </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-900">Kto musi zapłacić</h2>
            <a href="/invoices" class="text-xs font-medium text-blue-600 hover:underline">Wszystkie faktury</a>
        </div>
        <div class="p-6 text-sm text-slate-500">
            Wszystkie wystawione faktury zostały opłacone.
        </div>
    </section>
</div>
