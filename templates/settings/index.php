<?php

declare(strict_types=1);

use App\View;

/** @var array<string, mixed> $user */
/** @var array{host: string, port: int, username: string, password: string, encryption: string, from_address: string, from_name: string} $mailConfig */
$currentHour = (int) ($user['notify_hour'] ?? 10);
?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Ustawienia konta i powiadomień (per użytkownik) -->
    <section class="bg-white border border-slate-200 rounded-xl p-6">
        <h2 class="text-base font-semibold text-slate-900">Konto i powiadomienia</h2>
        <p class="text-xs text-slate-500 mt-0.5 mb-5">Ustawienia indywidualne dla Twojego konta — w tym godzina codziennych powiadomień.</p>

        <form method="post" action="/settings/profile" class="space-y-4">
            <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Imię i nazwisko</label>
                <input name="name" type="text" required value="<?= View::e((string) ($user['name'] ?? '')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Adres e-mail (logowanie, reset hasła i powiadomienia)</label>
                <input name="email" type="email" required value="<?= View::e((string) ($user['email'] ?? '')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label for="notify_hour" class="block text-xs font-medium text-slate-700 mb-1">Godzina powiadomień</label>
                    <select id="notify_hour" name="notify_hour" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white tabular-nums">
                        <?php for ($h = 0; $h <= 23; $h++): ?>
                            <option value="<?= View::e($h) ?>" <?= $h === $currentHour ? 'selected' : '' ?>>
                                <?= View::e(sprintf('%02d:00', $h)) ?><?= $h === 10 ? ' (domyślna)' : '' ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div>
                    <label for="notify_days_before" class="block text-xs font-medium text-slate-700 mb-1">Wyprzedzenie wystawienia (dni)</label>
                    <input id="notify_days_before" name="notify_days_before" type="number" min="0" max="60" value="<?= View::e((int) ($user['notify_days_before'] ?? 3)) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                </div>
            </div>

            <div class="space-y-2.5 pt-1">
                <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="notify_email_enabled" value="1" <?= (int) ($user['notify_email_enabled'] ?? 1) === 1 ? 'checked' : '' ?> class="rounded border-slate-300 text-blue-600">
                    <span>Wysyłaj codzienne podsumowanie na e-mail</span>
                </label>

                <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="notify_inapp_enabled" value="1" <?= (int) ($user['notify_inapp_enabled'] ?? 1) === 1 ? 'checked' : '' ?> class="rounded border-slate-300 text-blue-600">
                    <span>Pokazuj powiadomienia na stronie (ikona dzwonka)</span>
                </label>

                <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="notify_overdue_enabled" value="1" <?= (int) ($user['notify_overdue_enabled'] ?? 1) === 1 ? 'checked' : '' ?> class="rounded border-slate-300 text-blue-600">
                    <span>Powiadamiaj również o nieopłaconych fakturach po terminie</span>
                </label>
            </div>

            <div class="pt-2">
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700">
                    Zapisz ustawienia powiadomień
                </button>
            </div>
        </form>

        <!-- Powiadomienia przeglądarkowe (jak Teams / YouTube) -->
        <div class="mt-6 pt-5 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="text-sm font-medium text-slate-900">Powiadomienia przeglądarkowe (pulpitowe)</div>
                <div id="browser-notifications-status" class="text-xs text-slate-500 mt-0.5">Sprawdzanie uprawnień...</div>
            </div>
            <button type="button" id="enable-browser-notifications" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">
                Włącz w tej przeglądarce
            </button>
        </div>
    </section>

    <div class="space-y-6">
        <!-- Zmiana hasła -->
        <section class="bg-white border border-slate-200 rounded-xl p-6">
            <h2 class="text-base font-semibold text-slate-900">Zmiana hasła</h2>
            <p class="text-xs text-slate-500 mt-0.5 mb-4">Hasło musi mieć co najmniej 8 znaków.</p>

            <form method="post" action="/settings/password" class="space-y-3.5">
                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Obecne hasło</label>
                    <input name="current_password" type="password" required autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nowe hasło</label>
                    <input name="new_password" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Powtórz nowe hasło</label>
                    <input name="new_password_confirm" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                    Zmień hasło
                </button>
            </form>
        </section>

        <!-- Globalna konfiguracja SMTP -->
        <section class="bg-white border border-slate-200 rounded-xl p-6">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Serwer poczty SMTP</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Używany do powiadomień e-mail oraz linków resetowania hasła.</p>
                </div>
                <form method="post" action="/settings/test-email">
                    <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        Wyślij testowy e-mail
                    </button>
                </form>
            </div>

            <form method="post" action="/settings/smtp" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <input type="hidden" name="_csrf" value="<?= View::e(View::csrfToken()) ?>">

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Host SMTP</label>
                    <input name="mail_host" type="text" value="<?= View::e($mailConfig['host']) ?>" placeholder="mail.twojadomena.pl" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Port</label>
                        <input name="mail_port" type="number" value="<?= View::e($mailConfig['port']) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Szyfrowanie</label>
                        <select name="mail_encryption" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm bg-white">
                            <option value="tls" <?= $mailConfig['encryption'] === 'tls' ? 'selected' : '' ?>>STARTTLS</option>
                            <option value="ssl" <?= $mailConfig['encryption'] === 'ssl' ? 'selected' : '' ?>>SSL/TLS</option>
                            <option value="none" <?= $mailConfig['encryption'] === 'none' ? 'selected' : '' ?>>Brak</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Użytkownik SMTP</label>
                    <input name="mail_username" type="text" value="<?= View::e($mailConfig['username']) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Hasło SMTP</label>
                    <input name="mail_password" type="password" placeholder="Pozostaw puste, aby nie zmieniać" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Adres nadawcy (From)</label>
                    <input name="mail_from_address" type="email" value="<?= View::e($mailConfig['from_address']) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nazwa nadawcy</label>
                    <input name="mail_from_name" type="text" value="<?= View::e($mailConfig['from_name']) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-2 pt-1">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-medium hover:bg-slate-800">
                        Zapisz konfigurację SMTP
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>
