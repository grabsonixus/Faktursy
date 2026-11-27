# Faktursy

Prosty panel webowy do zarządzania fakturami, klientami i terminami wystawiania oraz płatności — zbudowany w ściśle typowanym **PHP 8.4** z bazą **MySQL/MariaDB**, **HTMX** i **Tailwind CSS**.

## Główne założenia

- **Klienci i usługi:** przypisywanie usług (cyklicznych lub jednorazowych) z kwotą brutto (PLN), datą ostatniej faktury oraz automatycznie wyliczanym kolejnym terminem wystawienia.
- **Lista faktur i PDF:** szybkie filtrowanie po kliencie, usłudze i statusie; wgrywanie i bezpieczny podgląd plików PDF (przechowywanych poza katalogiem `public/`).
- **Pulpit akcji:** natychmiastowy podgląd, komu trzeba wystawić fakturę oraz kto nie zapłacił lub jest po terminie.
- **Konta i logowanie:**
  - logowanie adresem e-mail i hasłem (brak publicznej rejestracji — konta dodawane są przez bazę lub skrypt CLI),
  - trwałe logowanie („Zapamiętaj mnie” na 90 dni z automatycznym odnawianiem),
  - zmiana hasła w ustawieniach oraz reset hasła przez e-mail.
- **Powiadomienia (e-mail + w aplikacji):**
  - powiadomienia w aplikacji (ikona dzwonka z licznikiem nieprzeczytanych),
  - codzienne podsumowanie e-mail wysyłane o godzinie wybranej indywidualnie dla każdego konta (domyślnie **10:00**),
  - zarządzanie preferencjami powiadomień oraz konfiguracją SMTP w panelu ustawień.

## Wymagania

- PHP **8.4+** z rozszerzeniami `pdo_mysql`, `mbstring`, `fileinfo`
- MySQL **8.0+** lub MariaDB **10.6+**
- Composer (opcjonalnie — do instalacji `phpmailer/phpmailer` oraz `phpstan/phpstan`)
- Serwer WWW (Apache z `mod_rewrite` lub Nginx, np. pod **Debian + ISPConfig**)

## Szybki start (lokalnie lub na serwerze ISPConfig)

1. Skopiuj plik konfiguracyjny i uzupełnij dane bazy MySQL:
   ```bash
   cp .env.example .env
   ```

2. Zaimportuj schemat bazy danych:
   ```bash
   mysql -u UZYTKOWNIK -p NAZWA_BAZY < database/schema.sql
   ```

3. Zainstaluj zależności (zalecane do wysyłki SMTP przez PHPMailer):
   ```bash
   composer install --no-dev --optimize-autoloader
   ```

4. Utwórz pierwsze konto administratora z poziomu CLI (bez formularza rejestracji):
   ```bash
   php bin/create-user.php "Jan Kowalski" "admin@example.com"
   ```

5. W ISPConfig ustaw katalog główny subdomeny na `public/` (lub użyj katalogu `web/` wskazującego na `public/`) oraz dodaj zadanie Cron uruchamiane co godzinę:
   ```cron
   0 * * * * php /sciezka/do/projektu/bin/send-notifications.php >> /sciezka/do/projektu/storage/logs/cron.log 2>&1
   ```

## Struktura katalogów

```text
bin/          Skrypty CLI (dodawanie konta, cron powiadomień)
config/       Konfiguracja aplikacji
database/     Schemat bazy danych MySQL
public/       Publiczny katalog WWW (front controller, .htaccess, zasoby)
src/          Kod źródłowy PHP 8.4 (PSR-4: App\)
storage/      Pliki PDF faktur oraz logi (poza katalogiem public/)
templates/    Szablony widoków HTML
```
