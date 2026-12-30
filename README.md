# PanData Volley (WDPAI Project)

Aplikacja do analizy i telemetrii siatkarskiej w PHP 8.3 uruchamiana w kontenerach Nginx i PHP-FPM. Projekt semestralny z przedmiotu WdPAI.

## Funkcje

| Obszar | Co robi |
|---|---|
| Strona startowa / Logowanie | Wyświetla formularz logowania pod `/` (oraz `/login`) i obsługuje tymczasowe logowanie administratora (`POST /login`, `POST /logout`). |
| Panel administratora | Strona główna admina pod `/admin` z responsywnym paskiem nawigacji. |
| Środowisko | Uruchamia Nginx, PHP-FPM, PostgreSQL, Mailpit oraz pgAdmin przez Docker Compose. |

## Tech stack

| Warstwa | Technologie |
|---|---|
| Backend | PHP 8.3 |
| Serwer HTTP | Nginx |
| Baza danych | PostgreSQL |
| Konteneryzacja | Docker, Docker Compose |
| Frontend | Semantyczny HTML5, CSS3 (Grid, Flexbox, Custom Properties) |

## Szybki start

```bash
cp .env.example .env
docker compose up --build -d
```

Aplikacja: **http://localhost:8080**

## Zasady developmentu

- Nazwy techniczne zapisujemy po angielsku.
- Sekrety przechowujemy w `.env`, którego nie commitujemy.
- Każdy commit opisuje jedną logiczną zmianę.

## Struktura projektu

```text
.
├── database/
│   └── init.sql
├── docker/
│   ├── db/
│   ├── nginx/
│   └── php/
├── public/
│   ├── css/
│   ├── views/
│   └── index.php
├── src/
│   ├── controllers/
│   └── Routing.php
├── .dockerignore
├── .env.example
├── composer.json
├── docker-compose.yaml
└── README.md
```

## Zadania cykliczne (CRON)

Kontener `cron` uruchamia harmonogram z `docker/cron/crontab` codziennie o `03:00`:

```cron
0 3 * * * /usr/local/bin/php /app/bin/cron-cleanup.php >/dev/null 2>> /app/storage/logs/cron.log
```

Skrypt `bin/cron-cleanup.php` usuwa wygasłe oraz wykorzystane tokeny z tabeli `user_tokens` oraz wpisy `audit_logs` starsze niż `CRON_AUDIT_RETENTION_DAYS` (domyślnie `90` dni).

Ręczne uruchomienie i sprawdzenie logów:

```bash
docker compose exec php php bin/cron-cleanup.php
docker compose exec php php bin/cron-cleanup.php --retention-days=90
docker compose exec cron crontab -l
cat storage/logs/cron.log
```

## Poczta (PHPMailer + Mailpit)

Wiadomości z zaproszeniami i linkami do resetu hasła (`/forgot-password`, `/reset-password`) są wysyłane przez `App\Service\MailerService` (`PHPMailer`). W środowisku lokalnym wszystkie wiadomości trafiają do **Mailpit**: **http://localhost:8025**.

## Testy jednostkowe (PHPUnit)

```bash
docker compose exec php vendor/bin/phpunit
```

## Autorzy

- Kacper Koczera — PanData Volley
