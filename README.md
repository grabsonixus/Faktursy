# Faktursy

Prosty, niezawodny panel webowy do zarządzania fakturami, klientami, usługami, plikami PDF oraz powiadomieniami — napisany w ściśle typowanym **PHP 8.4** z bazą **MySQL/MariaDB**, **HTMX** i **Tailwind CSS**.

## Funkcjonalności

- **Pulpit akcji:** natychmiastowy podgląd KPI oraz dwóch list: *Komu trzeba wystawić fakturę* i *Kto musi zapłacić* (z oznaczaniem „Opłacona” jednym kliknięciem i podglądem PDF).
- **Klienci i usługi:** przypisywanie usług (miesięcznych, kwartalnych, rocznych lub jednorazowych) z kwotą brutto (PLN), datą ostatniej faktury i automatycznie wyliczanym kolejnym terminem wystawienia.
- **Faktury i PDF:**
  - filtrowanie po kliencie, usłudze, statusie i wyszukiwanie po numerze,
  - karta kontekstowa wybranej usługi z ostatnim i zbliżającym się terminem wystawienia,
  - dodawanie faktur z automatyczną podpowiedzią kwoty i terminu płatności oraz aktualizacją dat usługi,
  - bezpieczne przechowywanie plików PDF poza katalogiem `public/`, podgląd w bocznej szufladzie i dogrywanie PDF do istniejących faktur.
- **Konta i logowanie:**
  - logowanie e-mailem i hasłem (brak publicznej rejestracji — konta dodawane są z bazy lub przez CLI),
  - trwałe logowanie („Zapamiętaj mnie” na 90 dni z automatycznym odnawianiem),
  - zmiana hasła w ustawieniach oraz przypomnienie/reset hasła przez e-mail.
- **Powiadomienia (e-mail + w aplikacji):**
  - powiadomienia na stronie (rozwijany dzwonek w górnym pasku + opcjonalne powiadomienia przeglądarkowe),
  - codzienne podsumowanie e-mail wysyłane o godzinie wybranej indywidualnie dla każdego konta (domyślnie **10:00**),
  - konfiguracja SMTP w panelu ustawień (obsługa `PHPMailer` oraz wbudowany klient SMTP niewymagający zewnętrznych zależności).

## Wymagania

- PHP **8.4+** z rozszerzeniami `pdo_mysql`, `mbstring`, `fileinfo`
- MySQL **8.0+** lub MariaDB **10.6+**
- Apache z `mod_rewrite` lub Nginx (np. VPS z **Debian + ISPConfig**)
- Composer *(opcjonalny — aplikacja ma wbudowany autoloader PSR-4 i klienta SMTP)*

## Wdrożenie na Debian + ISPConfig

1. W panelu ISPConfig utwórz nową witrynę/subdomenę (np. `faktury.twojadomena.pl`), wybierz **PHP 8.4**, włącz **Let's Encrypt SSL** oraz utwórz bazę MySQL i użytkownika bazy.
2. Sklonuj repozytorium do katalogu witryny (np. `/var/www/clients/clientX/webY/private/faktursy`) lub bezpośrednio do katalogu domowego witryny.
3. Skieruj katalog główny WWW na `public/`:
   - w ISPConfig w zakładce **Options → Apache Directives** ustaw `DocumentRoot {DOCROOT_CLIENT}/private/faktursy/public` (lub podmień pusty katalog `web` na symlink do `public`).
4. Skonfiguruj plik `.env`:
   ```bash
   cp .env.example .env
   nano .env
   ```
5. Zaimportuj schemat bazy danych:
   ```bash
   mysql -u UZYTKOWNIK -p NAZWA_BAZY < database/schema.sql
   ```
6. *(Opcjonalnie)* Zainstaluj PHPMailer przez Composer:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
7. Utwórz pierwsze konto administratora (brak widoku rejestracji w UI):
   ```bash
   php bin/create-user.php "Jan Kowalski" "admin@twojadomena.pl"
   ```
8. Dodaj zadanie **Cron** w ISPConfigu uruchamiane co godzinę (sprawdza indywidualną godzinę powiadomień każdego konta, domyślnie `10:00`):
   ```cron
   0 * * * * php /sciezka/do/projektu/bin/send-notifications.php >> /sciezka/do/projektu/storage/logs/cron.log 2>&1
   ```
   Aby ręcznie przetestować wysyłkę niezależnie od godziny:
   ```bash
   php bin/send-notifications.php --force
   ```

## Struktura projektu

```text
bin/          Skrypty CLI (create-user.php, send-notifications.php)
config/       Konfiguracja aplikacji
database/     Schemat bazy danych MySQL (schema.sql)
public/       Katalog publiczny WWW (index.php, .htaccess, zasoby)
src/          Kod źródłowy PHP 8.4 (Auth, Clients, Controllers, Domain, Http, Invoices, Mail, Notifications, Settings, Support)
storage/      Pliki PDF faktur oraz logi (poza public/)
templates/    Szablony HTML (Tailwind CSS + HTMX)
```
