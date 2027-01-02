# PanData Volley — Platforma analizy i telemetrii siatkarskiej

**Język / Language:** [Polski](#pandata-volley--platforma-analizy-i-telemetrii-siatkarskiej) | [English](#english-version)

> Projekt semestralny z przedmiotu **WdPAI** (Wprowadzenie do Projektowania Aplikacji Internetowych).  
> Wielodostępna (multi-tenant) aplikacja SaaS w **czystym PHP 8.3** (własna architektura MVC + kontener DI, bez frameworka PHP), **PostgreSQL 16**, **Nginx**, **Vanilla JS** oraz **CSS3**, uruchamiana w **Docker Compose**.  
> **Live Demo (Render):** https://pandata-volley.onrender.com/

---

## 1. Autor i podział odpowiedzialności

| Autor | Zakres odpowiedzialności |
|---|---|
| **Kacper Koczera** | Architektura MVC/DI, schemat PostgreSQL 16 (14 tabel, widoki, triggery, seed), bezpieczeństwo (RBAC, anti-IDOR, CSRF, sesje, uploady, bcrypt), moduły backendowe (`src/`), frontend (HTML5/CSS3/Vanilla JS, tryb jasny/ciemny, i18n PL/EN), silnik analizy akcji siatkarskich, eksport PDF (Dompdf), e-maile (PHPMailer/Mailpit), CRON, testy PHPUnit, audyt WCAG 2.1 AA, dokumentacja i przygotowanie wdrożenia. |

---

## 2. Opis problemu i główne funkcje

Kluby siatkarskie często rozpraszają analizę wideo, arkusze statystyczne, harmonogramy i uprawnienia użytkowników między wiele niezintegrowanych narzędzi. **PanData Volley** łączy te procesy w jednej, izolowanej dla każdego klubu platformie:

- **Multi-tenant i 5 ról z izolacją RBAC (`AccessGuard`):** `super_admin` (`/platform/*`), `admin` (`/admin/*`), `coach` (`/coach/*`), `analyst` (`/analyst/*`), `player` (`/player/*`).
- **Biblioteka meczów i odtwarzacz YouTube Unlisted:** filtrowanie (`GET /api/matches`), wiele ujęć kamer na mecz, ścisła walidacja URL (`YouTubeService`), osadzanie wyłącznie przez `https://www.youtube-nocookie.com/embed/...`.
- **Interaktywne Analysis Studio (split-screen):** lewy panel — wideo YouTube z kontrolkami `-5s/+5s` i prędkością `0.5x–1.5x`; prawy panel — maszyna stanów kodowania akcji (*zagrywka → przyjęcie → rozegranie → atak → blok/obrona*), rotacja `P1–P6`, automatyczne przeliczanie wyniku seta (trigger PostgreSQL) oraz `player_match_stats`, cofanie ostatniej akcji (*Undo*).
- **Raport analizy meczu, Karta Zawodnika i eksport PDF (`Dompdf`):** KPI zespołowe, dystrybucja rozgrywającego, pełny box score, klikalny timeline wideo (`-2s`), dedykowana karta zawodnika dla roli `player` z porównaniem do średnich sezonowych oraz pobieranie raportów PDF (czcionka `DejaVu Sans` z polskimi znakami).
- **Harmonogram tygodniowy i miesięczny (`Schedule`):** pełny CRUD dla trenera (`coach`), widok tylko do odczytu dla analityka i zawodnika, automatyczne łączenie z meczami z tabeli `matches`.
- **Zarządzanie klubem i kontami (`Club Admin`):** edycja metadanych klubu + bezpieczny upload herbu i avatarów (`FileUploadService`, weryfikacja `finfo_file()`, limit `2 MB`, losowe nazwy plików), CRUD członków klubu i profili zawodniczych (`player_profiles`).
- **Panel Super Admina (`/platform/*`):** transakcyjne tworzenie klubu z pierwszym `club_admin`, przełączanie aktywności klubów i kont przez Fetch API, katalog globalnych użytkowników i dziennik audytu (`audit_logs`).
- **Przekrojowe funkcje WdPAI:** lokalizacja **PL / EN** (zapis w sesji, cookie i DB), wysyłka zaproszeń i resetu hasła (**PHPMailer + Mailpit**), cykliczne czyszczenie tokenów i starych logów (**CRON**), zestaw testów jednostkowych (**PHPUnit**), tryb **Light / Dark** bez efektu FOUC.

---

## 3. Zrzuty ekranu (Desktop i Mobile)

### Widoki Desktop (`1440×900`)

| Logowanie (`/login`, Dark) | Panel Super Admina (`/platform`, Dark) |
|---|---|
| ![Logowanie Desktop](./docs/screenshots/desktop-01-login.png) | ![Panel Super Admina Desktop](./docs/screenshots/desktop-02-platform-overview.png) |

| Club Admin — Klub (`/admin/club`, Dark) | Harmonogram Trenera (`/coach/schedule`, Dark) |
|---|---|
| ![Club Admin Desktop](./docs/screenshots/desktop-03-admin-club.png) | ![Harmonogram Desktop](./docs/screenshots/desktop-04-coach-schedule.png) |

| Mecze i wideo YouTube (`/analyst/matches?match=1`, Dark) | Analysis Studio (`/analyst/analytics/1/studio`, Dark) |
|---|---|
| ![Mecze i wideo Desktop](./docs/screenshots/desktop-05-matches-video.png) | ![Analysis Studio Desktop](./docs/screenshots/desktop-06-analysis-studio.png) |

| Raport analizy meczu (`/analyst/analytics/1/report`, Dark) | Karta Zawodnika (`/player/analytics/1/report`, Light) |
|---|---|
| ![Raport analizy Desktop](./docs/screenshots/desktop-07-analysis-report.png) | ![Karta Zawodnika Light Desktop](./docs/screenshots/desktop-08-player-card-light.png) |

### Widoki Mobile (`375×812`)

| Logowanie | Home Trenera (dolny tab bar) | Harmonogram |
|---|---|---|
| ![Logowanie Mobile](./docs/screenshots/mobile-01-login.png) | ![Home Trenera Mobile](./docs/screenshots/mobile-02-coach-home.png) | ![Harmonogram Mobile](./docs/screenshots/mobile-03-schedule.png) |

| Mecze i wideo | Analysis Studio | Raport (motyw jasny) |
|---|---|---|
| ![Mecze Mobile](./docs/screenshots/mobile-04-matches-video.png) | ![Analysis Studio Mobile](./docs/screenshots/mobile-05-analysis-studio.png) | ![Raport Mobile Light](./docs/screenshots/mobile-06-analysis-report.png) |

---

## 4. Architektura aplikacji

Aplikacja wykorzystuje warstwową architekturę **MVC + DI + Service + Repository**, gdzie jedynym punktem wejścia HTTP jest `public/index.php`:

```mermaid
flowchart TD
    Browser["Przeglądarka (HTML5 / CSS3 / Vanilla JS / Fetch API)"]
    Nginx["Nginx (server_tokens off, nagłówki bezpieczeństwa, blokada /uploads/*.php)"]
    Front["public/index.php (Front Controller)"]
    Router["App\Routing (GET/POST/PUT/PATCH/DELETE, {id}, {param:regex})"]
    Ctrl["Kontrolery (src/controllers/* — cienka warstwa)"]
    Sec["Security (AccessGuard, AuthService, SessionManager, CsrfTokenManager)"]
    Svc["Serwisy domenowe (src/Service/* — transakcje i walidacja)"]
    Repo["Repozytoria (*RepositoryInterface + Pdo*Repository)"]
    Model["Encje readonly (src/Model/*)"]
    DB[("PostgreSQL 16 (14 tabel, 2 widoki, 3 triggery)")]
    View["Widoki PHP (public/views/* + layout.html.php + partials)"]
    Err["ErrorResponder (HTML / JSON 400–500)"]

    Browser --> Nginx --> Front --> Router --> Ctrl
    Router --> Err
    Ctrl --> Sec
    Ctrl --> Svc
    Ctrl --> Repo
    Ctrl --> View
    Svc --> Repo
    Svc --> Model
    Repo --> Model
    Repo --> DB
    View --> Browser
    Ctrl -.-> Err
```

### Struktura katalogów

```text
.
├── bin/
│   └── cron-cleanup.php            # CLI CRON czyszczący wygasłe tokeny i stare audit_logs
├── database/
│   └── init.sql                    # idempotentny schemat (14 tabel, triggery, widoki, seed)
├── docker/
│   ├── cron/crontab                # harmonogram CRON (03:00 codziennie)
│   ├── db/Dockerfile               # PostgreSQL 16
│   ├── nginx/                      # dev Nginx (server_tokens off, security headers)
│   ├── php/                        # PHP 8.3 FPM + rozszerzenia + pandata.ini
│   └── production/                 # jedno-kontenerowy Dockerfile + nginx template + entrypoint
├── docs/
│   ├── screenshots/                # 8 zrzutów desktop + 6 mobile
│   └── wcag/                       # wcag-report.md, audit-results.json, lighthouse PNG
├── public/                         # jedyny publiczny document root
│   ├── assets/brand/               # logo light/dark
│   ├── css/                        # zewnętrzne arkusze stylów (zero inline style="")
│   ├── js/                         # modułowy Vanilla JS (Fetch API, studio, kalendarz, i18n)
│   ├── uploads/                    # avatars/, clubs/ (blokada wykonywania PHP w Nginx)
│   ├── views/                      # layout, partials, errors, platform, admin, coach, analyst, player, shared, reports
│   └── index.php                   # front controller i definicje tras
├── src/
│   ├── Config/                     # Env, Database (discrete + DATABASE_URL), ContainerFactory
│   ├── controllers/                # Security, Locale, Platform, Admin, Coach, Analyst, Player, MatchApi, AnalyticsApi
│   ├── Enum/UserRole.php           # 5 ról systemowych
│   ├── Http/                       # Request, ErrorResponder, wyjątki HTTP
│   ├── I18n/Translator.php         # obsługa PL/EN
│   ├── Model/                      # niemutowalne klasy readonly
│   ├── Repository/                 # interfejsy + implementacje PDO (prepared statements)
│   ├── Security/                   # SessionManager, CsrfTokenManager, AuthService, AccessGuard
│   ├── Service/                    # logika biznesowa, YouTube, PDF, Mailer, FileUpload, RallyAnalysis, CRON
│   ├── Container.php               # lekki kontener DI
│   └── Routing.php                 # router
├── storage/logs/cron.log           # dziennik wykonań zadania CRON
├── tests/Unit/                     # izolowane testy jednostkowe PHPUnit
├── translations/                   # słowniki en.php i pl.php
├── .env.example                    # szablon zmiennych środowiskowych
├── composer.json
├── docker-compose.yaml
├── phpunit.xml
└── render.yaml                     # gotowy blueprint deploymentu dla Render
```

---

## 5. Diagram ERD bazy danych (Mermaid)

Schemat w pełni odpowiada finalnemu plikowi [`database/init.sql`](./database/init.sql) (**14 tabel** w 3NF z kluczami obcymi `RESTRICT`/`CASCADE`/`SET NULL`, ograniczeniami `CHECK` i indeksami).

```mermaid
erDiagram
    ROLES ||--o{ USERS : "assigns role"
    CLUBS ||--o{ USERS : "scopes tenant"
    CLUBS ||--o{ MATCHES : "owns"
    CLUBS ||--o{ CLUB_SCHEDULE_EVENTS : "schedules"
    CLUBS ||--o{ AUDIT_LOGS : "records scope"

    USERS ||--o| PLAYER_PROFILES : "extends player"
    USERS ||--o{ USER_TOKENS : "has tokens"
    USERS ||--o{ CLUBS : "created_by"
    USERS ||--o{ USERS : "created_by"
    USERS ||--o{ MATCHES : "created_by"
    USERS ||--o{ MATCH_VIDEOS : "uploaded_by"
    USERS ||--o{ MATCH_IMPORTS : "uploaded_by"
    USERS ||--o{ MATCH_EVENTS : "created_by"
    USERS ||--o{ MATCH_ANALYSIS_SESSIONS : "updated_by"
    USERS ||--o{ CLUB_SCHEDULE_EVENTS : "created_by"
    USERS ||--o{ AUDIT_LOGS : "actor"

    PLAYER_PROFILES ||--o{ PLAYER_MATCH_STATS : "tracked in"
    PLAYER_PROFILES ||--o{ MATCH_EVENTS : "performs"

    MATCHES ||--o{ MATCH_SETS : "contains"
    MATCHES ||--o{ MATCH_VIDEOS : "links"
    MATCHES ||--o{ MATCH_IMPORTS : "imports"
    MATCHES ||--o{ PLAYER_MATCH_STATS : "aggregates"
    MATCHES ||--o{ MATCH_EVENTS : "logs"
    MATCHES ||--o| MATCH_ANALYSIS_SESSIONS : "has session"

    MATCH_VIDEOS ||--o{ MATCH_EVENTS : "synchronizes"
    MATCH_VIDEOS ||--o{ MATCH_ANALYSIS_SESSIONS : "active video"

    ROLES {
        int id PK
        varchar code UK
        varchar name
        varchar description
    }

    CLUBS {
        int id PK
        varchar name
        varchar short_name
        varchar slug UK
        varchar city
        varchar league
        varchar logo_path
        boolean is_active
        int created_by FK
        timestamptz created_at
        timestamptz updated_at
        varchar home_venue
        varchar contact_email
        varchar current_season
    }

    USERS {
        int id PK
        int role_id FK
        int club_id FK
        varchar email UK
        varchar password_hash
        varchar first_name
        varchar last_name
        varchar avatar_path
        varchar preferred_locale
        boolean is_active
        timestamptz last_login_at
        int created_by FK
        timestamptz created_at
        timestamptz updated_at
    }

    PLAYER_PROFILES {
        int user_id PK,FK
        smallint jersey_number
        varchar position
        smallint height_cm
        smallint reach_attack_cm
        smallint reach_block_cm
        varchar dominant_hand
        date birth_date
        varchar status
    }

    USER_TOKENS {
        int id PK
        int user_id FK
        varchar token_type
        varchar selector UK
        varchar token_hash
        timestamptz expires_at
        timestamptz used_at
        timestamptz created_at
    }

    MATCHES {
        int id PK
        int club_id FK
        varchar opponent_name
        varchar competition
        varchar season
        timestamptz match_date
        varchar location
        boolean is_home
        varchar status
        smallint club_sets_won
        smallint opponent_sets_won
        text notes
        int created_by FK
        timestamptz created_at
        timestamptz updated_at
    }

    MATCH_SETS {
        int id PK
        int match_id FK
        smallint set_number
        smallint club_points
        smallint opponent_points
        smallint duration_minutes
    }

    MATCH_VIDEOS {
        int id PK
        int match_id FK
        int uploaded_by FK
        varchar title
        varchar camera_angle
        varchar youtube_url
        varchar youtube_video_id
        int duration_seconds
        timestamptz created_at
    }

    MATCH_IMPORTS {
        int id PK
        int match_id FK
        int uploaded_by FK
        varchar original_filename
        varchar stored_path
        varchar file_format
        int file_size_bytes
        varchar file_sha256
        varchar status
        text error_message
        int rows_imported
        timestamptz imported_at
    }

    PLAYER_MATCH_STATS {
        int id PK
        int match_id FK
        int player_user_id FK
        varchar player_name_snapshot
        smallint jersey_number
        smallint sets_played
        smallint points_total
        smallint serves_total
        smallint serve_aces
        smallint serve_errors
        smallint receptions_total
        smallint reception_positive
        smallint reception_perfect
        smallint reception_errors
        smallint attacks_total
        smallint attack_kills
        smallint attack_errors
        smallint attack_blocked
        smallint blocks_kill
        smallint digs
    }

    MATCH_EVENTS {
        int id PK
        int match_id FK
        int match_video_id FK
        int player_user_id FK
        smallint set_number
        smallint rally_number
        varchar skill
        varchar evaluation
        smallint zone_from
        smallint zone_to
        int video_timestamp_sec
        text description
        int created_by FK
        timestamptz created_at
        varchar team_side
        varchar action_detail
        smallint rotation
        varchar point_awarded_to
    }

    MATCH_ANALYSIS_SESSIONS {
        int match_id PK,FK
        int match_video_id FK
        varchar starting_server
        smallint current_set
        smallint current_rotation
        varchar current_server
        jsonb lineup_json
        varchar status
        int updated_by FK
        timestamptz created_at
        timestamptz updated_at
    }

    CLUB_SCHEDULE_EVENTS {
        int id PK
        int club_id FK
        varchar title
        varchar event_type
        timestamptz starts_at
        timestamptz ends_at
        varchar location
        text notes
        int created_by FK
        timestamptz created_at
        timestamptz updated_at
    }

    AUDIT_LOGS {
        int id PK
        int user_id FK
        int club_id FK
        varchar action
        varchar entity_type
        int entity_id
        varchar ip_address
        jsonb metadata
        timestamptz created_at
    }
```

**Widoki SQL (2):**
- `v_club_overview` — agregacja klubów (liczba użytkowników wg ról, meczów, nagrań, ostatnia aktywność).
- `v_player_season_stats` — sezonowe statystyki zawodników wraz z `% Pos`/`% Perf` przyjęcia i skutecznością/efektywnością ataku.

**Funkcje i triggery (3):**
- `fn_users_role_club_scope()` / `trg_users_role_club_scope` — wymusza `club_id IS NULL` dla `super_admin` oraz `club_id IS NOT NULL` dla ról klubowych.
- `fn_match_sets_recalculate_score()` / `trg_match_sets_recalculate_score` — automatycznie przelicza `matches.club_sets_won` i `opponent_sets_won` po zmianie `match_sets`.
- `fn_set_updated_at()` / `trg_set_updated_at` — aktualizuje `updated_at` w tabelach `clubs`, `users`, `matches`, `match_analysis_sessions`, `club_schedule_events`.

---

## 6. Tabela routingu i endpointów

Zsynchronizowana z [`public/index.php`](./public/index.php):

### Publiczne, autoryzacja i i18n

| Metoda | Ścieżka | Kontroler | Dostęp / CSRF |
|---|---|---|---|
| `GET` | `/`, `/login` | `SecurityController::login` | Publiczny |
| `POST` | `/login` | `SecurityController::authenticate` | Publiczny + CSRF |
| `POST` | `/logout` | `SecurityController::logout` | Zalogowany + CSRF |
| `POST` | `/locale` | `LocaleController::switchLocale` | Publiczny/Zalogowany + CSRF (`pl`/`en`) |
| `GET`/`POST` | `/forgot-password` | `SecurityController::forgotPassword` / `sendPasswordReset` | Publiczny (+ CSRF dla `POST`) |
| `GET`/`POST` | `/reset-password` | `SecurityController::resetPassword` / `processPasswordReset` | Token jednorazowy (+ CSRF dla `POST`) |
| `GET` | `/privacy` | `SecurityController::privacy` | Publiczny (PL/EN) |
| `GET` | `/api/auth/me` | `SecurityController::me` | Zalogowany (`401` JSON) |

### Panel Super Admina (`/platform/*`, rola `super_admin`)

| Metoda | Ścieżka | Opis |
|---|---|---|
| `GET` | `/platform` | Overview platformy (`v_club_overview`, ostatnie `audit_logs`) |
| `GET`/`POST` | `/platform/profile`, `/platform/profile/password` | Profil i zmiana hasła (`+ CSRF`) |
| `GET`/`POST` | `/platform/clubs` | Lista i transakcyjne tworzenie klubu + `club_admin` (`+ CSRF`) |
| `GET`/`POST` | `/platform/clubs/{id}` | Szczegóły i edycja klubu (`{id}` = dodatni `int`, `+ CSRF`) |
| `GET` | `/platform/clubs/slug/{slug:[a-z0-9-]+}` | **Trasa regex** — wyszukiwanie klubu po slugu |
| `GET`/`POST` | `/platform/admins` | Zarządzanie administratorami klubów (`+ CSRF`) |
| `GET` | `/platform/users` | Globalny katalog użytkowników |
| `GET` | `/platform/audit` | Filtrowany dziennik audytu |
| `POST` | `/api/platform/clubs/{id}/toggle` | Fetch API — aktywacja/dezaktywacja klubu (`+ CSRF`) |
| `POST` | `/api/platform/users/{id}/toggle` | Fetch API — aktywacja/dezaktywacja konta (`+ CSRF`) |

### API JSON (Fetch API)

| Metoda | Ścieżka | Dostęp / CSRF |
|---|---|---|
| `GET` | `/api/matches` | Zalogowany użytkownik klubowy (izolacja po `club_id`, `?q=&season=&status=`) |
| `GET` | `/api/analytics/{matchId}/state` | `admin`, `coach`, `analyst` (`403` dla `player`) |
| `POST` | `/api/analytics/{matchId}/setup` | `admin`, `coach`, `analyst` + `X-CSRF-Token` |
| `POST` | `/api/analytics/{matchId}/rallies` | `admin`, `coach`, `analyst` + `X-CSRF-Token` |
| `DELETE` | `/api/analytics/{matchId}/events/{eventId}` | `admin`, `coach`, `analyst` + `X-CSRF-Token` |
| `POST` | `/api/analytics/{matchId}/complete` | `admin`, `coach`, `analyst` + `X-CSRF-Token` |
| `POST` | `/api/analytics/{matchId}/discard` | `admin`, `coach`, `analyst` + `X-CSRF-Token` |
| `GET` | `/api/analytics/{matchId}/events` | Wszystkie 4 role klubowe (izolacja po `club_id`) |

### Przestrzenie klubowe (`/{role}/*`: `admin`, `coach`, `analyst`, `player`)

| Metoda | Ścieżka | Uprawnienia |
|---|---|---|
| `GET` | `/{role}` | Dashboard roli (`admin`, `coach`, `analyst`, `player`) |
| `GET`/`POST` | `/{role}/profile`, `/{role}/profile/password` | Własny profil, avatar i hasło (`+ CSRF`) |
| `GET` | `/admin/club`, `POST /admin/club` | Tylko `admin` — metadane klubu i upload herbu (`+ CSRF`) |
| `GET`/`POST` | `/admin/accounts`, `/admin/accounts/{id}`, `/admin/accounts/{id}/toggle` | Tylko `admin` — CRUD kont klubowych, `player_profiles`, avatarów (`+ CSRF`) |
| `GET` | `/coach/schedule`, `/analyst/schedule`, `/player/schedule` | `week`/`month` (zapisy `POST` tylko dla `coach`; `analyst`/`player` → `403`) |
| `GET` | `/{role}/matches`, `/{role}/matches/{id}` | Wszystkie 4 role klubowe (`POST` create/edit/delete/videos tylko staff; `player` → `403`) |
| `GET` | `/{role}/analytics` | Hub analityki (`Create Analysis` tylko staff) |
| `GET` | `/{role}/analytics/{id}/studio` | Tylko `admin`, `coach`, `analyst` (`player` → `403`) |
| `GET` | `/{role}/analytics/{id}/report` | Staff: pełny raport meczu; `player`: osobista Karta Zawodnika |
| `GET` | `/{role}/analytics/{id}/report/pdf` | Pobieranie raportu PDF (`application/pdf`, `no-store`) |
| `GET` | `/coach/players`, `/analyst/players` | Katalog zawodników i historia meczowa (tylko `coach`/`analyst`) |

---

## 7. Uruchomienie w Dockerze (Quick Start)

```bash
cp .env.example .env
docker compose up --build -d
```

Po starcie kontenerów usługi są dostępne pod adresami:

| Usługa | Adres / Port | Przeznaczenie |
|---|---|---|
| **PanData Volley (Nginx + PHP 8.3)** | http://localhost:8080 | Aplikacja webowa (`APP_PORT`) |
| **Mailpit (Web UI)** | http://localhost:8025 | Podgląd lokalnych e-maili SMTP |
| **pgAdmin 4** | http://localhost:5050 | Zarządzanie bazą danych (`PGADMIN_PORT`) |
| **PostgreSQL 16** | `localhost:5433` | Baza danych (wewnątrz sieci Docker: `db:5432`) |
| **CRON** | kontener `cron` | Codzienne czyszczenie tokenów/logów o `03:00` |

### Przydatne polecenia i weryfikacja czystego środowiska

```bash
# Pełny reset wolumenu bazy i czysty start
docker compose down -v
docker compose up --build -d --wait

# Status kontenerów i logi
docker compose ps
docker compose logs --tail=50 server php db

# Odświeżenie autoloadera Composera i lint PHP
docker compose exec -T php composer dump-autoload
docker compose exec -T php php -l src/Config/Database.php
```

---

## 8. Zmienne środowiskowe (`.env.example`)

| Zmienna | Domyślna wartość | Opis |
|---|---|---|
| `APP_ENV` | `development` | Tryb pracy (`development` / `production`) |
| `APP_PORT` | `8080` | Port hosta dla serwera Nginx |
| `APP_URL` | `http://localhost:8080` | Publiczny bazowy adres aplikacji (linki w e-mailach) |
| `DB_HOST` | `db` | Host bazy PostgreSQL (Docker Compose) |
| `DB_PORT` | `5432` | Port PostgreSQL |
| `POSTGRES_DB` | `pandata_volley` | Nazwa bazy danych |
| `POSTGRES_USER` | `pandata` | Użytkownik PostgreSQL |
| `POSTGRES_PASSWORD` | `change_me` | Hasło użytkownika bazy |
| `DATABASE_URL` *(opcjonalnie)* | — | Connection string `postgres://` / `postgresql://` (Render/Railway/Fly.io) |
| `DB_SSLMODE` *(opcjonalnie)* | — | Nadpisanie `sslmode` (`require`, `verify-full`, itp.) |
| `DB_AUTO_INIT` *(opcjonalnie)* | `false` | `true` uruchamia idempotentny `database/init.sql` w `docker/production/entrypoint.sh` |
| `MAIL_HOST` | `mailpit` | Host serwera SMTP |
| `MAIL_PORT` | `1025` | Port SMTP (`587` lub `2525` dla TLS w produkcji — `2525` wymagany na Render Free) |
| `MAIL_USERNAME` | — | Login SMTP (wymagany poza Mailpit) |
| `MAIL_PASSWORD` | — | Hasło SMTP |
| `MAIL_ENCRYPTION` | — | Szyfrowanie SMTP (`tls` / `ssl`) |
| `MAIL_FROM_ADDRESS` | `no-reply@pandatavolley.com` | Adres nadawcy |
| `MAIL_FROM_NAME` | `"PanData Volley"` | Nazwa nadawcy |
| `CRON_AUDIT_RETENTION_DAYS` | `90` | Retencja wpisów w `audit_logs` (dni) |
| `PGADMIN_PORT` | `5050` | Port interfejsu pgAdmin |
| `PGADMIN_DEFAULT_EMAIL` | `admin@pandatavolley.com` | Login do pgAdmin |
| `PGADMIN_DEFAULT_PASSWORD` | `change_me` | Hasło do pgAdmin |

---

## 9. Import bazy danych i konta demo

Przy czystym starcie Docker automatycznie wykonuje [`database/init.sql`](./database/init.sql). Ponowny, bezpieczny (idempotentny) import można uruchomić poleceniem:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/01_init.sql'
```

**Hasło do WSZYSTKICH kont demo:** `Demo1234!`

| Rola | Kafelek logowania | Klub | Email |
|---|---|---|---|
| `super_admin` | `Admin` | Globalny (`NULL`) | `superadmin@pandata.com` |
| `admin` | `Admin` | Pandata Kraków (Club 1) | `admin@krakow.com` |
| `coach` | `Coach` | Pandata Kraków (Club 1) | `coach@krakow.com` |
| `analyst` | `Analyst` | Pandata Kraków (Club 1) | `analyst@krakow.com` |
| `player` | `Player` | Pandata Kraków (Club 1) | `player@krakow.com` *(+ `player2`–`player7@krakow.com`)* |
| `admin` | `Admin` | Gryf Miechów (Club 2 — IDOR) | `admin@miechow.com` |
| `coach` | `Coach` | Gryf Miechów (Club 2 — IDOR) | `coach@miechow.com` |
| `analyst` | `Analyst` | Gryf Miechów (Club 2 — IDOR) | `analyst@miechow.com` |
| `player` | `Player` | Gryf Miechów (Club 2 — IDOR) | `player@miechow.com` *(+ `player2@miechow.com`)* |

---

## 10. Testy automatyczne (PHPUnit)

```bash
docker compose exec -T php vendor/bin/phpunit
```

Zestawy testów jednostkowych w `tests/Unit/` (przypadki poprawne oraz błędne/graniczne):
- `AccessGuardTest`, `AuthServiceTest`, `CsrfTokenManagerTest`, `UserRoleTest`
- `DatabaseDsnTest` (parametry dyskretne, `DATABASE_URL`, `sslmode`, błędy walidacji)
- `FileUploadServiceTest`, `YouTubeServiceTest`, `RallyAnalysisServiceTest`
- `PasswordResetServiceTest`, `CronCleanupServiceTest`, `RoutingTest`, `TranslatorTest`

Wynik ostatniego uruchomienia (zaktualizowany w bramce weryfikacyjnej Stage 11):
```text
PHPUnit 12.5.52 (PHP 8.3.38) — OK (62 tests, 2545 assertions)
```

---

## 11. Raport dostępności WCAG 2.1 AA i responsywności

Pełny raport znajduje się w [`docs/wcag/wcag-report.md`](./docs/wcag/wcag-report.md) (surowe dane: [`docs/wcag/audit-results.json`](./docs/wcag/audit-results.json)).

- **Data audytu:** `2027-01-01`
- **Narzędzia:** Google Lighthouse, `axe-core` (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`), audyt viewportów (`375px`, `768px`, `1440px`), testy klawiatury (`Tab`, `:focus-visible`, `Escape` na modalach).
- **Wynik `axe-core` (20 widoków × Light & Dark):** `78` grup / `397` instancji → **`0` naruszeń**.
- **Responsywność (60 kombinacji widok × viewport):** `1` przepełnienie (`/platform` @ `375px`: `256px`) → **`0` przepełnień**.
- **Google Lighthouse Accessibility:** **`100 / 100`** na `/login`, `/platform`, `/admin/club`, `/analyst/matches/1`, `/analyst/analytics/1/report`.
- **Główne poprawki:** podniesienie kontrastu palety Light/Dark (`--color-muted`, `--color-primary`, `--color-accent-text`), usunięcie wygaszania `opacity` w kalendarzu/profilu, `minmax(0, 1fr)` w `.platform-grid-2`, dodanie `skip-link`, globalnego `:focus-visible` oraz `id="main-content"` w brakujących widokach, poprawa `label-content-name-mismatch` na przełączniku języka i avatarze.

![Lighthouse Accessibility Report](./docs/wcag/lighthouse-accessibility.png)

---

## 12. Security Bingo — dowody w kodzie

| Wymaganie bezpieczeństwa | Implementacja i dokładna lokalizacja w repozytorium |
|---|---|
| **Haszowanie haseł (bcrypt)** | `password_hash(..., PASSWORD_BCRYPT)` i `password_verify()` + dummy hash przeciw timing attacks: `src/Security/AuthService.php` (`authenticate()`), `src/Service/PasswordResetService.php`, `src/Service/AccountProfileService.php`, `src/Service/ClubManagementService.php`. |
| **Ochrona przed enumeracją kont** | Jednolity komunikat `401` w `AuthService::GENERIC_AUTH_FAILURE_MESSAGE` (`src/Security/AuthService.php`) oraz identyczna odpowiedź `303` w `/forgot-password` (`src/Service/PasswordResetService.php`). |
| **SQL Injection** | Wyłącznie prepared statements PDO z `PDO::ATTR_EMULATE_PREPARES => false` (`src/Config/Database.php`); wszystkie repozytoria `src/Repository/Pdo*Repository.php` + escapowanie znaków wieloznacznych `LIKE`/`ILIKE` z `ESCAPE '!'`. |
| **CSRF (Cross-Site Request Forgery)** | `src/Security/CsrfTokenManager.php` (`random_bytes(32)`, `hash_equals()`, `assertValid()` zwraca `403`) egzekwowany na trasach mutujących `POST`/`DELETE` oraz nagłówek `X-CSRF-Token` dla Fetch API. |
| **XSS (Cross-Site Scripting)** | Escapowanie wszystkich danych wyjściowych przez `htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')` w widokach `public/views/**/*.php`; bezpieczne osadzanie JSON (`JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`). |
| **Bezpieczne sesje i ciasteczka** | `src/Security/SessionManager.php` (`PANDATA_SESSID`, `use_strict_mode=1`, `use_only_cookies=1`, `HttpOnly`, `SameSite=Lax`, `session_regenerate_id(true)` po logowaniu); `remember_me` split-token (`selector:validator`, SHA-256, rotacja) w `src/Security/AuthService.php`. |
| **Cache-Control dla stron prywatnych** | `SessionManager::sendNoCacheHeaders()` (`Cache-Control: no-store, no-cache, must-revalidate, max-age=0`) oraz `ErrorResponder` dla `401`/`403` i `PdfReportService` dla plików PDF. |
| **RBAC po stronie serwera** | `src/Security/AccessGuard.php` (`requireAuthenticated()`, `requireRoles()`, `requireClubAccess()`) + enum `src/Enum/UserRole.php` — `player` otrzymuje `403` na `/studio`, zapisach analizy, harmonogramu i wideo. |
| **Anti-IDOR / izolacja tenanta** | Każde zapytanie w repozytoriach klubowych filtruje po `$user->clubId` z sesji bazodanowej (nigdy z `$_POST`/query); próba dostępu między `pandata-krakow` i `gryf-miechow` zwraca `403`/`404`. |
| **Bezpieczny upload obrazów** | `src/Service/FileUploadService.php` (`UPLOAD_ERR_OK`, limit `2 MB`, whitelist rozszerzeń `jpg`/`jpeg`/`png`/`webp`, weryfikacja MIME przez `finfo_file()`, `getimagesize()`, losowa nazwa `bin2hex(random_bytes(16))`, w bazie tylko ścieżka względna `/uploads/...`). |
| **Blokada wykonywania skryptów w `/uploads`** | `docker/nginx/nginx.conf` i `docker/production/nginx.conf.template`: `location ~* ^/uploads/.*\.(?:php|phtml|phar)(?:$|/) { deny all; }` + `location ~ /\. { deny all; }`. |
| **Walidacja zewnętrznych URL (YouTube)** | `src/Service/YouTubeService.php` (whitelist hostów YouTube, regex `^[A-Za-z0-9_-]{11}$`, odrzucanie `javascript:`/obcych domen, embed wyłącznie przez `youtube-nocookie.com`). |
| **Nagłówki bezpieczeństwa i ukrywanie wersji** | `server_tokens off`, `fastcgi_hide_header X-Powered-By`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin` w Nginx oraz `expose_php = Off` w PHP. |
| **Ścisłe typy i brak superglobalnych w kontrolerach** | `declare(strict_types=1)` w plikach PHP, niemutowalne `App\Http\Request` (`src/Http/Request.php`) zamiast `$_GET`/`$_POST`/`$_COOKIE`/`$_SERVER`. |
| **Bezpieczna obsługa błędów i audyt** | `src/Http/ErrorResponder.php` (logowanie szczegółów przez `error_log()`, brak stack trace w odpowiedzi HTML/JSON) oraz dziennik `audit_logs` (`src/Repository/PdoAuditLogRepository.php`). |
| **Walidacja na poziomie bazy danych** | `database/init.sql`: klucze obce, ograniczenia `CHECK`, `UNIQUE` oraz trigger `trg_users_role_club_scope`. |

---

## 13. Zadania cykliczne (CRON) i poczta (PHPMailer + Mailpit)

### CRON (`bin/cron-cleanup.php`)
Kontener `cron` uruchamia harmonogram z [`docker/cron/crontab`](./docker/cron/crontab) codziennie o **`03:00`**:

```cron
0 3 * * * /usr/local/bin/php /app/bin/cron-cleanup.php >/dev/null 2>> /app/storage/logs/cron.log
```

Skrypt idempotentnie usuwa wygasłe/wykorzystane tokeny z `user_tokens` oraz wpisy `audit_logs` starsze niż `CRON_AUDIT_RETENTION_DAYS` (domyślnie `90` dni):

```bash
docker compose exec -T php php bin/cron-cleanup.php
docker compose exec -T php php bin/cron-cleanup.php --retention-days=90
docker compose exec -T cron crontab -l
cat storage/logs/cron.log
```

### Poczta (`MailerService` + PHPMailer + Mailpit)
- **Zaproszenia** nowych kont tworzonych przez `PlatformManagementService` i `ClubManagementService` (link `/reset-password?selector=...&token=...`).
- **Odzyskiwanie hasła** (`GET/POST /forgot-password`, `GET/POST /reset-password`) z jednorazowym tokenem SHA-256 i ochroną przed enumeracją kont.
- Lokalny podgląd wszystkich wiadomości w **Mailpit**: **http://localhost:8025**.

---

## 14. Deploy produkcyjny (Criterion #36)

**Live Public URL:** https://pandata-volley.onrender.com/

Repozytorium zawiera gotową konfigurację jedno-kontenerowego wdrożenia (Nginx + PHP 8.3 FPM + `postgresql-client` + `composer install --no-dev --optimize-autoloader`):

- [`docker/production/Dockerfile`](./docker/production/Dockerfile)
- [`docker/production/nginx.conf.template`](./docker/production/nginx.conf.template) (nasłuchuje na `${PORT}`, `server_tokens off`, blokada `/uploads/*.php`, nagłówki bezpieczeństwa)
- [`docker/production/entrypoint.sh`](./docker/production/entrypoint.sh) (konfiguruje port, katalogi `uploads`/`logs` oraz opcjonalnie uruchamia idempotentny `database/init.sql` gdy `DB_AUTO_INIT=true`)
- [`render.yaml`](./render.yaml) (Blueprint dla **Render Free**: Web Service + PostgreSQL 16, `MAIL_PORT=2525`)

**Obsługa `DATABASE_URL`:** `src/Config/Database.php` automatycznie rozpoznaje `DATABASE_URL` (`postgres://` / `postgresql://`) wraz z parametrem `sslmode` (lub zmienną `DB_SSLMODE`), zachowując pełną kompatybilność z lokalnym `docker-compose.yaml`.

**Uwagi dotyczące darmowego planu Render (`plan: free`):**
- **SMTP na porcie `2525`:** Render blokuje wychodzący ruch SMTP na portach `25`, `465` i `587` w darmowym planie Web Service, dlatego produkcyjny Blueprint domyślnie używa `MAIL_PORT=2525` (obsługiwanego m.in. przez Mailtrap SMTP z `MAIL_ENCRYPTION=tls`).
- **Cold start:** darmowy Web Service usypia po 15 minutach bezczynności — pierwsze wybudzenie trwa ok. 30–60 s.
- **Pliki przesyłane (`/app/public/uploads`):** na planie `free` brak trwałego dysku (`disk:`), więc nowo przesłane avatary i herby klubów są efemeryczne i znikają po restarcie/redeployu kontenera.
- **Baza danych:** darmowa baza PostgreSQL 16 na Renderze jest aktywna przez 30 dni od utworzenia.

**Wdrożenie na Render / Railway / Fly.io:**
1. Wypchnij gałąź `main` do repozytorium zdalnego.
2. Na **Render** wybierz *New → Blueprint* i wskaż plik `render.yaml` (utworzy Web Service i bazę PostgreSQL 16 na planie `free`).
3. Uzupełnij zmienne oznaczone jako `sync: false` (`APP_URL`, `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`).
4. Zweryfikuj endpoint `/login` (health check), logowanie dla ról demo (`Demo1234!`), `/privacy`, odtwarzacz YouTube, eksport PDF, upload obrazków i wysyłkę e-maili.

---

<a id="english-version"></a>

# PanData Volley — Volleyball Video & Telemetry Analysis Platform

**Language / Język:** [Polski](#pandata-volley--platforma-analizy-i-telemetrii-siatkarskiej) | [English](#english-version)

> Semester project for the **WdPAI** (Introduction to Web Application Design) course.  
> Multi-tenant SaaS application built with **pure PHP 8.3** (custom MVC + DI container, no PHP framework), **PostgreSQL 16**, **Nginx**, **Vanilla JS**, and **CSS3**, containerized with **Docker Compose**.  
> **Live Demo (Render):** https://pandata-volley.onrender.com/

---

## 1. Author & Responsibilities

| Author | Scope of Responsibilities |
|---|---|
| **Kacper Koczera** | MVC/DI architecture, PostgreSQL 16 schema (14 tables, views, triggers, seed), security (RBAC, anti-IDOR, CSRF, sessions, uploads, bcrypt), backend modules (`src/`), frontend (HTML5/CSS3/Vanilla JS, Light/Dark theme, PL/EN i18n), volleyball rally analysis engine, PDF export (Dompdf), email delivery (PHPMailer/Mailpit), CRON, PHPUnit tests, WCAG 2.1 AA audit, documentation, and deployment setup. |

---

## 2. Problem Statement & Core Features

Volleyball clubs often scatter video analysis, statistical spreadsheets, team schedules, and user permissions across multiple disconnected tools. **PanData Volley** consolidates these workflows into a single, tenant-isolated platform:

- **Multi-tenant architecture & 5 RBAC-isolated roles (`AccessGuard`):** `super_admin` (`/platform/*`), `admin` (`/admin/*`), `coach` (`/coach/*`), `analyst` (`/analyst/*`), `player` (`/player/*`).
- **Match library & YouTube Unlisted player:** live filtering (`GET /api/matches`), multiple camera angles per match, strict URL validation (`YouTubeService`), embedded exclusively via `https://www.youtube-nocookie.com/embed/...`.
- **Interactive Analysis Studio (split-screen):** left pane — YouTube video with `-5s/+5s` seek and `0.5x–1.5x` playback speed controls; right pane — guided rally coding state machine (*serve → reception → set → attack → block/defense*), `P1–P6` rotation tracking, automatic set score recalculation (PostgreSQL trigger) and `player_match_stats`, plus *Undo* for the last rally.
- **Match analysis report, Player Card & PDF export (`Dompdf`):** team KPIs, setter distribution, full box score, clickable video timeline (`-2s`), dedicated personal Player Card for the `player` role with season average comparisons, and downloadable PDF reports (`DejaVu Sans` with full Polish diacritics support).
- **Weekly & monthly team schedule (`Schedule`):** full CRUD for the `coach` role, read-only view for analysts and players, automatic merging with fixtures from the `matches` table.
- **Club & account management (`Club Admin`):** club metadata editing + secure crest and avatar uploads (`FileUploadService`, `finfo_file()` MIME check, `2 MB` limit, random hex filenames), club member CRUD, and athletic player profiles (`player_profiles`).
- **Super Admin console (`/platform/*`):** transactional club creation together with its initial `club_admin`, Fetch API active/inactive toggling for clubs and accounts, global user directory, and filterable audit logs (`audit_logs`).
- **Cross-cutting WdPAI features:** **PL / EN** localization (persisted in session, cookie, and DB), account invitations and password resets (**PHPMailer + Mailpit/Mailtrap**), scheduled token and audit log cleanup (**CRON**), isolated unit test suite (**PHPUnit**), and anti-FOUC **Light / Dark** theme switching.

---

## 3. Screenshots (Desktop & Mobile)

### Desktop Views (`1440×900`)

| Sign In (`/login`, Dark) | Super Admin Console (`/platform`, Dark) |
|---|---|
| ![Sign In Desktop](./docs/screenshots/desktop-01-login.png) | ![Super Admin Desktop](./docs/screenshots/desktop-02-platform-overview.png) |

| Club Admin — Club (`/admin/club`, Dark) | Coach Schedule (`/coach/schedule`, Dark) |
|---|---|
| ![Club Admin Desktop](./docs/screenshots/desktop-03-admin-club.png) | ![Coach Schedule Desktop](./docs/screenshots/desktop-04-coach-schedule.png) |

| Matches & YouTube Video (`/analyst/matches?match=1`, Dark) | Analysis Studio (`/analyst/analytics/1/studio`, Dark) |
|---|---|
| ![Matches and Video Desktop](./docs/screenshots/desktop-05-matches-video.png) | ![Analysis Studio Desktop](./docs/screenshots/desktop-06-analysis-studio.png) |

| Match Analysis Report (`/analyst/analytics/1/report`, Dark) | Player Card (`/player/analytics/1/report`, Light) |
|---|---|
| ![Match Analysis Report Desktop](./docs/screenshots/desktop-07-analysis-report.png) | ![Player Card Light Desktop](./docs/screenshots/desktop-08-player-card-light.png) |

### Mobile Views (`375×812`)

| Sign In | Coach Home (bottom tab bar) | Schedule |
|---|---|---|
| ![Sign In Mobile](./docs/screenshots/mobile-01-login.png) | ![Coach Home Mobile](./docs/screenshots/mobile-02-coach-home.png) | ![Schedule Mobile](./docs/screenshots/mobile-03-schedule.png) |

| Matches & Video | Analysis Studio | Report (Light theme) |
|---|---|---|
| ![Matches Mobile](./docs/screenshots/mobile-04-matches-video.png) | ![Analysis Studio Mobile](./docs/screenshots/mobile-05-analysis-studio.png) | ![Report Mobile Light](./docs/screenshots/mobile-06-analysis-report.png) |

---

## 4. Application Architecture

The application follows a layered **MVC + DI + Service + Repository** architecture with `public/index.php` as the single HTTP entry point:

```mermaid
flowchart TD
    Browser["Browser (HTML5 / CSS3 / Vanilla JS / Fetch API)"]
    Nginx["Nginx (server_tokens off, security headers, /uploads/*.php blocked)"]
    Front["public/index.php (Front Controller)"]
    Router["App\Routing (GET/POST/PUT/PATCH/DELETE, {id}, {param:regex})"]
    Ctrl["Controllers (src/controllers/* — thin layer)"]
    Sec["Security (AccessGuard, AuthService, SessionManager, CsrfTokenManager)"]
    Svc["Domain Services (src/Service/* — transactions & validation)"]
    Repo["Repositories (*RepositoryInterface + Pdo*Repository)"]
    Model["Readonly Entities (src/Model/*)"]
    DB[("PostgreSQL 16 (14 tables, 2 views, 3 triggers)")]
    View["PHP Views (public/views/* + layout.html.php + partials)"]
    Err["ErrorResponder (HTML / JSON 400–500)"]

    Browser --> Nginx --> Front --> Router --> Ctrl
    Router --> Err
    Ctrl --> Sec
    Ctrl --> Svc
    Ctrl --> Repo
    Ctrl --> View
    Svc --> Repo
    Svc --> Model
    Repo --> Model
    Repo --> DB
    View --> Browser
    Ctrl -.-> Err
```

### Directory Structure

```text
.
├── bin/
│   └── cron-cleanup.php            # CLI CRON purging expired tokens and old audit_logs
├── database/
│   └── init.sql                    # idempotent schema (14 tables, triggers, views, seed)
├── docker/
│   ├── cron/crontab                # CRON schedule (daily at 03:00)
│   ├── db/Dockerfile               # PostgreSQL 16
│   ├── nginx/                      # dev Nginx (server_tokens off, security headers)
│   ├── php/                        # PHP 8.3 FPM + extensions + pandata.ini
│   └── production/                 # single-container Dockerfile + nginx template + entrypoint
├── docs/
│   ├── screenshots/                # 8 desktop + 6 mobile screenshots
│   └── wcag/                       # wcag-report.md, audit-results.json, lighthouse PNG
├── public/                         # single public document root
│   ├── assets/brand/               # light/dark brand logos
│   ├── css/                        # external stylesheets (zero inline style="")
│   ├── js/                         # modular Vanilla JS (Fetch API, studio, schedule, i18n)
│   ├── uploads/                    # avatars/, clubs/ (PHP execution blocked in Nginx)
│   ├── views/                      # layout, partials, errors, platform, admin, coach, analyst, player, shared, reports
│   └── index.php                   # front controller and route definitions
├── src/
│   ├── Config/                     # Env, Database (discrete + DATABASE_URL), ContainerFactory
│   ├── controllers/                # Security, Locale, Platform, Admin, Coach, Analyst, Player, MatchApi, AnalyticsApi
│   ├── Enum/UserRole.php           # 5 system roles
│   ├── Http/                       # Request, ErrorResponder, HTTP exceptions
│   ├── I18n/Translator.php         # PL/EN localization
│   ├── Model/                      # immutable readonly classes
│   ├── Repository/                 # interfaces + PDO implementations (prepared statements)
│   ├── Security/                   # SessionManager, CsrfTokenManager, AuthService, AccessGuard
│   ├── Service/                    # business logic, YouTube, PDF, Mailer, FileUpload, RallyAnalysis, CRON
│   ├── Container.php               # lightweight DI container
│   └── Routing.php                 # router
├── storage/logs/cron.log           # CRON execution log
├── tests/Unit/                     # isolated PHPUnit unit tests
├── translations/                   # en.php and pl.php catalogs
├── .env.example                    # environment variables template
├── composer.json
├── docker-compose.yaml
├── phpunit.xml
└── render.yaml                     # Render deployment blueprint
```

---

## 5. Database ERD (Mermaid)

The schema matches the final [`database/init.sql`](./database/init.sql) (**14 tables** in 3NF with `RESTRICT`/`CASCADE`/`SET NULL` foreign keys, `CHECK` constraints, and indexes).

```mermaid
erDiagram
    ROLES ||--o{ USERS : "assigns role"
    CLUBS ||--o{ USERS : "scopes tenant"
    CLUBS ||--o{ MATCHES : "owns"
    CLUBS ||--o{ CLUB_SCHEDULE_EVENTS : "schedules"
    CLUBS ||--o{ AUDIT_LOGS : "records scope"

    USERS ||--o| PLAYER_PROFILES : "extends player"
    USERS ||--o{ USER_TOKENS : "has tokens"
    USERS ||--o{ CLUBS : "created_by"
    USERS ||--o{ USERS : "created_by"
    USERS ||--o{ MATCHES : "created_by"
    USERS ||--o{ MATCH_VIDEOS : "uploaded_by"
    USERS ||--o{ MATCH_IMPORTS : "uploaded_by"
    USERS ||--o{ MATCH_EVENTS : "created_by"
    USERS ||--o{ MATCH_ANALYSIS_SESSIONS : "updated_by"
    USERS ||--o{ CLUB_SCHEDULE_EVENTS : "created_by"
    USERS ||--o{ AUDIT_LOGS : "actor"

    PLAYER_PROFILES ||--o{ PLAYER_MATCH_STATS : "tracked in"
    PLAYER_PROFILES ||--o{ MATCH_EVENTS : "performs"

    MATCHES ||--o{ MATCH_SETS : "contains"
    MATCHES ||--o{ MATCH_VIDEOS : "links"
    MATCHES ||--o{ MATCH_IMPORTS : "imports"
    MATCHES ||--o{ PLAYER_MATCH_STATS : "aggregates"
    MATCHES ||--o{ MATCH_EVENTS : "logs"
    MATCHES ||--o| MATCH_ANALYSIS_SESSIONS : "has session"

    MATCH_VIDEOS ||--o{ MATCH_EVENTS : "synchronizes"
    MATCH_VIDEOS ||--o{ MATCH_ANALYSIS_SESSIONS : "active video"

    ROLES {
        int id PK
        varchar code UK
        varchar name
        varchar description
    }

    CLUBS {
        int id PK
        varchar name
        varchar short_name
        varchar slug UK
        varchar city
        varchar league
        varchar logo_path
        boolean is_active
        int created_by FK
        timestamptz created_at
        timestamptz updated_at
        varchar home_venue
        varchar contact_email
        varchar current_season
    }

    USERS {
        int id PK
        int role_id FK
        int club_id FK
        varchar email UK
        varchar password_hash
        varchar first_name
        varchar last_name
        varchar avatar_path
        varchar preferred_locale
        boolean is_active
        timestamptz last_login_at
        int created_by FK
        timestamptz created_at
        timestamptz updated_at
    }

    PLAYER_PROFILES {
        int user_id PK,FK
        smallint jersey_number
        varchar position
        smallint height_cm
        smallint reach_attack_cm
        smallint reach_block_cm
        varchar dominant_hand
        date birth_date
        varchar status
    }

    USER_TOKENS {
        int id PK
        int user_id FK
        varchar token_type
        varchar selector UK
        varchar token_hash
        timestamptz expires_at
        timestamptz used_at
        timestamptz created_at
    }

    MATCHES {
        int id PK
        int club_id FK
        varchar opponent_name
        varchar competition
        varchar season
        timestamptz match_date
        varchar location
        boolean is_home
        varchar status
        smallint club_sets_won
        smallint opponent_sets_won
        text notes
        int created_by FK
        timestamptz created_at
        timestamptz updated_at
    }

    MATCH_SETS {
        int id PK
        int match_id FK
        smallint set_number
        smallint club_points
        smallint opponent_points
        smallint duration_minutes
    }

    MATCH_VIDEOS {
        int id PK
        int match_id FK
        int uploaded_by FK
        varchar title
        varchar camera_angle
        varchar youtube_url
        varchar youtube_video_id
        int duration_seconds
        timestamptz created_at
    }

    MATCH_IMPORTS {
        int id PK
        int match_id FK
        int uploaded_by FK
        varchar original_filename
        varchar stored_path
        varchar file_format
        int file_size_bytes
        varchar file_sha256
        varchar status
        text error_message
        int rows_imported
        timestamptz imported_at
    }

    PLAYER_MATCH_STATS {
        int id PK
        int match_id FK
        int player_user_id FK
        varchar player_name_snapshot
        smallint jersey_number
        smallint sets_played
        smallint points_total
        smallint serves_total
        smallint serve_aces
        smallint serve_errors
        smallint receptions_total
        smallint reception_positive
        smallint reception_perfect
        smallint reception_errors
        smallint attacks_total
        smallint attack_kills
        smallint attack_errors
        smallint attack_blocked
        smallint blocks_kill
        smallint digs
    }

    MATCH_EVENTS {
        int id PK
        int match_id FK
        int match_video_id FK
        int player_user_id FK
        smallint set_number
        smallint rally_number
        varchar skill
        varchar evaluation
        smallint zone_from
        smallint zone_to
        int video_timestamp_sec
        text description
        int created_by FK
        timestamptz created_at
        varchar team_side
        varchar action_detail
        smallint rotation
        varchar point_awarded_to
    }

    MATCH_ANALYSIS_SESSIONS {
        int match_id PK,FK
        int match_video_id FK
        varchar starting_server
        smallint current_set
        smallint current_rotation
        varchar current_server
        jsonb lineup_json
        varchar status
        int updated_by FK
        timestamptz created_at
        timestamptz updated_at
    }

    CLUB_SCHEDULE_EVENTS {
        int id PK
        int club_id FK
        varchar title
        varchar event_type
        timestamptz starts_at
        timestamptz ends_at
        varchar location
        text notes
        int created_by FK
        timestamptz created_at
        timestamptz updated_at
    }

    AUDIT_LOGS {
        int id PK
        int user_id FK
        int club_id FK
        varchar action
        varchar entity_type
        int entity_id
        varchar ip_address
        jsonb metadata
        timestamptz created_at
    }
```

**SQL Views (2):**
- `v_club_overview` — club aggregation (user counts per role, matches, video links, last activity).
- `v_player_season_stats` — seasonal player statistics including positive/perfect reception `%` and attack kill/net efficiency `%`.

**Functions & Triggers (3):**
- `fn_users_role_club_scope()` / `trg_users_role_club_scope` — enforces `club_id IS NULL` for `super_admin` and `club_id IS NOT NULL` for club-scoped roles.
- `fn_match_sets_recalculate_score()` / `trg_match_sets_recalculate_score` — automatically recalculates `matches.club_sets_won` and `opponent_sets_won` when `match_sets` changes.
- `fn_set_updated_at()` / `trg_set_updated_at` — updates `updated_at` on `clubs`, `users`, `matches`, `match_analysis_sessions`, and `club_schedule_events`.

---

## 6. Routing & Endpoints Table

Synchronized with [`public/index.php`](./public/index.php):

### Public, Authentication & i18n

| Method | Path | Controller | Access / CSRF |
|---|---|---|---|
| `GET` | `/`, `/login` | `SecurityController::login` | Public |
| `POST` | `/login` | `SecurityController::authenticate` | Public + CSRF |
| `POST` | `/logout` | `SecurityController::logout` | Authenticated + CSRF |
| `POST` | `/locale` | `LocaleController::switchLocale` | Public/Authenticated + CSRF (`pl`/`en`) |
| `GET`/`POST` | `/forgot-password` | `SecurityController::forgotPassword` / `sendPasswordReset` | Public (+ CSRF for `POST`) |
| `GET`/`POST` | `/reset-password` | `SecurityController::resetPassword` / `processPasswordReset` | Single-use token (+ CSRF for `POST`) |
| `GET` | `/privacy` | `SecurityController::privacy` | Public (PL/EN) |
| `GET` | `/api/auth/me` | `SecurityController::me` | Authenticated (`401` JSON) |

### Super Admin Console (`/platform/*`, role `super_admin`)

| Method | Path | Description |
|---|---|---|
| `GET` | `/platform` | Platform overview (`v_club_overview`, recent `audit_logs`) |
| `GET`/`POST` | `/platform/profile`, `/platform/profile/password` | Profile and password update (`+ CSRF`) |
| `GET`/`POST` | `/platform/clubs` | Club directory and transactional creation of club + `club_admin` (`+ CSRF`) |
| `GET`/`POST` | `/platform/clubs/{id}` | Club details and metadata update (`{id}` = positive `int`, `+ CSRF`) |
| `GET` | `/platform/clubs/slug/{slug:[a-z0-9-]+}` | **Regex route** — lookup club by URL slug |
| `GET`/`POST` | `/platform/admins` | Club administrators management (`+ CSRF`) |
| `GET` | `/platform/users` | Global users directory |
| `GET` | `/platform/audit` | Filterable security audit log |
| `POST` | `/api/platform/clubs/{id}/toggle` | Fetch API — activate/deactivate club (`+ CSRF`) |
| `POST` | `/api/platform/users/{id}/toggle` | Fetch API — activate/deactivate account (`+ CSRF`) |

### JSON API (Fetch API)

| Method | Path | Access / CSRF |
|---|---|---|
| `GET` | `/api/matches` | Authenticated club user (`club_id` isolated, `?q=&season=&status=`) |
| `GET` | `/api/analytics/{matchId}/state` | `admin`, `coach`, `analyst` (`403` for `player`) |
| `POST` | `/api/analytics/{matchId}/setup` | `admin`, `coach`, `analyst` + `X-CSRF-Token` |
| `POST` | `/api/analytics/{matchId}/rallies` | `admin`, `coach`, `analyst` + `X-CSRF-Token` |
| `DELETE` | `/api/analytics/{matchId}/events/{eventId}` | `admin`, `coach`, `analyst` + `X-CSRF-Token` |
| `POST` | `/api/analytics/{matchId}/complete` | `admin`, `coach`, `analyst` + `X-CSRF-Token` |
| `POST` | `/api/analytics/{matchId}/discard` | `admin`, `coach`, `analyst` + `X-CSRF-Token` |
| `GET` | `/api/analytics/{matchId}/events` | All 4 club roles (`club_id` isolated) |

### Club Workspaces (`/{role}/*`: `admin`, `coach`, `analyst`, `player`)

| Method | Path | Permissions |
|---|---|---|
| `GET` | `/{role}` | Role dashboard (`admin`, `coach`, `analyst`, `player`) |
| `GET`/`POST` | `/{role}/profile`, `/{role}/profile/password` | Own profile, avatar, and password (`+ CSRF`) |
| `GET` | `/admin/club`, `POST /admin/club` | `admin` only — club metadata and crest upload (`+ CSRF`) |
| `GET`/`POST` | `/admin/accounts`, `/admin/accounts/{id}`, `/admin/accounts/{id}/toggle` | `admin` only — club account CRUD, `player_profiles`, avatars (`+ CSRF`) |
| `GET` | `/coach/schedule`, `/analyst/schedule`, `/player/schedule` | `week`/`month` views (`POST` writes only for `coach`; `analyst`/`player` → `403`) |
| `GET` | `/{role}/matches`, `/{role}/matches/{id}` | All 4 club roles (`POST` create/edit/delete/videos staff only; `player` → `403`) |
| `GET` | `/{role}/analytics` | Analytics Hub (`Create Analysis` staff only) |
| `GET` | `/{role}/analytics/{id}/studio` | `admin`, `coach`, `analyst` only (`player` → `403`) |
| `GET` | `/{role}/analytics/{id}/report` | Staff: full match report; `player`: personal Player Card |
| `GET` | `/{role}/analytics/{id}/report/pdf` | PDF report download (`application/pdf`, `no-store`) |
| `GET` | `/coach/players`, `/analyst/players` | Squad directory and match history (`coach`/`analyst` only) |

---

## 7. Running with Docker (Quick Start)

```bash
cp .env.example .env
docker compose up --build -d
```

Once started, services are available at:

| Service | URL / Port | Purpose |
|---|---|---|
| **PanData Volley (Nginx + PHP 8.3)** | http://localhost:8080 | Web application (`APP_PORT`) |
| **Mailpit (Web UI)** | http://localhost:8025 | Local SMTP email preview |
| **pgAdmin 4** | http://localhost:5050 | Database management (`PGADMIN_PORT`) |
| **PostgreSQL 16** | `localhost:5433` | Database (inside Docker network: `db:5432`) |
| **CRON** | `cron` container | Daily token/log cleanup at `03:00` |

### Useful Commands & Clean-Environment Verification

```bash
# Full database volume reset and clean start
docker compose down -v
docker compose up --build -d --wait

# Container status and logs
docker compose ps
docker compose logs --tail=50 server php db

# Refresh Composer autoloader and lint PHP
docker compose exec -T php composer dump-autoload
docker compose exec -T php php -l src/Config/Database.php
```

---

## 8. Environment Variables (`.env.example`)

| Variable | Default | Description |
|---|---|---|
| `APP_ENV` | `development` | Runtime mode (`development` / `production`) |
| `APP_PORT` | `8080` | Host port for Nginx |
| `APP_URL` | `http://localhost:8080` | Public base URL (used in email links) |
| `DB_HOST` | `db` | PostgreSQL host (Docker Compose) |
| `DB_PORT` | `5432` | PostgreSQL port |
| `POSTGRES_DB` | `pandata_volley` | Database name |
| `POSTGRES_USER` | `pandata` | PostgreSQL username |
| `POSTGRES_PASSWORD` | `change_me` | Database password |
| `DATABASE_URL` *(optional)* | — | Connection string `postgres://` / `postgresql://` (Render/Railway/Fly.io) |
| `DB_SSLMODE` *(optional)* | — | Override `sslmode` (`require`, `verify-full`, etc.) |
| `DB_AUTO_INIT` *(optional)* | `false` | `true` runs idempotent `database/init.sql` in `docker/production/entrypoint.sh` |
| `MAIL_HOST` | `mailpit` | SMTP server host |
| `MAIL_PORT` | `1025` | SMTP port (`587` or `2525` for TLS in production — `2525` required on Render Free) |
| `MAIL_USERNAME` | — | SMTP username (required outside Mailpit) |
| `MAIL_PASSWORD` | — | SMTP password |
| `MAIL_ENCRYPTION` | — | SMTP encryption (`tls` / `ssl`) |
| `MAIL_FROM_ADDRESS` | `no-reply@pandatavolley.com` | Sender email address |
| `MAIL_FROM_NAME` | `"PanData Volley"` | Sender display name |
| `CRON_AUDIT_RETENTION_DAYS` | `90` | Retention period for `audit_logs` (days) |
| `PGADMIN_PORT` | `5050` | pgAdmin web UI port |
| `PGADMIN_DEFAULT_EMAIL` | `admin@pandatavolley.com` | pgAdmin login email |
| `PGADMIN_DEFAULT_PASSWORD` | `change_me` | pgAdmin password |

---

## 9. Database Import & Demo Accounts

On a clean start, Docker automatically executes [`database/init.sql`](./database/init.sql). An idempotent re-import can be triggered safely with:

```bash
docker compose exec -T db sh -c 'psql -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB" -f /docker-entrypoint-initdb.d/01_init.sql'
```

**Password for ALL demo accounts:** `Demo1234!`

| Role | Login Tile | Club | Email |
|---|---|---|---|
| `super_admin` | `Admin` | Global (`NULL`) | `superadmin@pandata.com` |
| `admin` | `Admin` | Pandata Kraków (Club 1) | `admin@krakow.com` |
| `coach` | `Coach` | Pandata Kraków (Club 1) | `coach@krakow.com` |
| `analyst` | `Analyst` | Pandata Kraków (Club 1) | `analyst@krakow.com` |
| `player` | `Player` | Pandata Kraków (Club 1) | `player@krakow.com` *(+ `player2`–`player7@krakow.com`)* |
| `admin` | `Admin` | Gryf Miechów (Club 2 — IDOR) | `admin@miechow.com` |
| `coach` | `Coach` | Gryf Miechów (Club 2 — IDOR) | `coach@miechow.com` |
| `analyst` | `Analyst` | Gryf Miechów (Club 2 — IDOR) | `analyst@miechow.com` |
| `player` | `Player` | Gryf Miechów (Club 2 — IDOR) | `player@miechow.com` *(+ `player2@miechow.com`)* |

---

## 10. Automated Tests (PHPUnit)

```bash
docker compose exec -T php vendor/bin/phpunit
```

Unit test suites in `tests/Unit/` (covering both valid and error/edge cases):
- `AccessGuardTest`, `AuthServiceTest`, `CsrfTokenManagerTest`, `UserRoleTest`
- `DatabaseDsnTest` (discrete params, `DATABASE_URL`, `sslmode`, validation errors)
- `FileUploadServiceTest`, `YouTubeServiceTest`, `RallyAnalysisServiceTest`
- `PasswordResetServiceTest`, `CronCleanupServiceTest`, `RoutingTest`, `TranslatorTest`

Latest test run result:
```text
PHPUnit 12.5.52 (PHP 8.3.38) — OK (62 tests, 2545 assertions)
```

---

## 11. WCAG 2.1 AA Accessibility & Responsiveness Report

Full report available at [`docs/wcag/wcag-report.md`](./docs/wcag/wcag-report.md) (raw data: [`docs/wcag/audit-results.json`](./docs/wcag/audit-results.json)).

- **Audit date:** `2027-01-01`
- **Tools:** Google Lighthouse, `axe-core` (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`), multi-viewport audit (`375px`, `768px`, `1440px`), keyboard navigation checks (`Tab`, `:focus-visible`, `Escape` on modals).
- **`axe-core` results (20 views × Light & Dark):** `78` groups / `397` instances → **`0` violations**.
- **Responsiveness (60 view × viewport combinations):** `1` overflow (`/platform` @ `375px`: `256px`) → **`0` overflows**.
- **Google Lighthouse Accessibility:** **`100 / 100`** on `/login`, `/platform`, `/admin/club`, `/analyst/matches/1`, `/analyst/analytics/1/report`.
- **Key fixes:** raised Light/Dark contrast tokens (`--color-muted`, `--color-primary`, `--color-accent-text`), removed dimming `opacity` in calendar/profile views, added `minmax(0, 1fr)` in `.platform-grid-2`, added `skip-link`, global `:focus-visible`, and missing `id="main-content"` landmarks, and resolved `label-content-name-mismatch` on the language switcher and avatar button.

![Lighthouse Accessibility Report](./docs/wcag/lighthouse-accessibility.png)

---

## 12. Security Bingo — Code Evidence

| Security Requirement | Implementation & Exact Repository Location |
|---|---|
| **Password hashing (bcrypt)** | `password_hash(..., PASSWORD_BCRYPT)` and `password_verify()` + dummy hash against timing attacks: `src/Security/AuthService.php` (`authenticate()`), `src/Service/PasswordResetService.php`, `src/Service/AccountProfileService.php`, `src/Service/ClubManagementService.php`. |
| **Account enumeration protection** | Uniform `401` message in `AuthService::GENERIC_AUTH_FAILURE_MESSAGE` (`src/Security/AuthService.php`) and identical `303` response on `/forgot-password` (`src/Service/PasswordResetService.php`). |
| **SQL Injection prevention** | Prepared PDO statements only with `PDO::ATTR_EMULATE_PREPARES => false` (`src/Config/Database.php`); all repositories `src/Repository/Pdo*Repository.php` + wildcard escaping for `LIKE`/`ILIKE` with `ESCAPE '!'`. |
| **CSRF protection** | `src/Security/CsrfTokenManager.php` (`random_bytes(32)`, `hash_equals()`, `assertValid()` returning `403`) enforced on mutating `POST`/`DELETE` routes plus `X-CSRF-Token` header for Fetch API. |
| **XSS prevention** | Output escaping via `htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')` across `public/views/**/*.php`; safe inline JSON encoding (`JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`). |
| **Secure sessions & cookies** | `src/Security/SessionManager.php` (`PANDATA_SESSID`, `use_strict_mode=1`, `use_only_cookies=1`, `HttpOnly`, `SameSite=Lax`, `session_regenerate_id(true)` on login); `remember_me` split-token (`selector:validator`, SHA-256, rotation) in `src/Security/AuthService.php`. |
| **Cache-Control for private pages** | `SessionManager::sendNoCacheHeaders()` (`Cache-Control: no-store, no-cache, must-revalidate, max-age=0`), plus `ErrorResponder` for `401`/`403` and `PdfReportService` for PDF responses. |
| **Server-side RBAC** | `src/Security/AccessGuard.php` (`requireAuthenticated()`, `requireRoles()`, `requireClubAccess()`) + `src/Enum/UserRole.php` enum — `player` receives `403` on `/studio`, analysis writes, schedule writes, and video mutations. |
| **Anti-IDOR / tenant isolation** | Every club repository query scopes by `$user->clubId` from the verified DB session (never from `$_POST`/query); cross-club access between `pandata-krakow` and `gryf-miechow` returns `403`/`404`. |
| **Safe image uploads** | `src/Service/FileUploadService.php` (`UPLOAD_ERR_OK`, `2 MB` max, extension whitelist `jpg`/`jpeg`/`png`/`webp`, real MIME check via `finfo_file()`, `getimagesize()`, random `bin2hex(random_bytes(16))` filename, relative `/uploads/...` path only in DB). |
| **Script execution blocked in `/uploads`** | `docker/nginx/nginx.conf` and `docker/production/nginx.conf.template`: `location ~* ^/uploads/.*\.(?:php|phtml|phar)(?:$|/) { deny all; }` + `location ~ /\. { deny all; }`. |
| **External URL validation (YouTube)** | `src/Service/YouTubeService.php` (YouTube host whitelist, regex `^[A-Za-z0-9_-]{11}$`, rejects `javascript:`/foreign hosts, embeds exclusively via `youtube-nocookie.com`). |
| **Security headers & version hiding** | `server_tokens off`, `fastcgi_hide_header X-Powered-By`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin` in Nginx plus `expose_php = Off` in PHP. |
| **Strict typing & no superglobals in controllers** | `declare(strict_types=1)` across PHP files and immutable `App\Http\Request` (`src/Http/Request.php`) instead of direct `$_GET`/`$_POST`/`$_COOKIE`/`$_SERVER`. |
| **Safe error handling & audit trail** | `src/Http/ErrorResponder.php` (logs details via `error_log()`, never leaks stack traces in HTML/JSON) and `audit_logs` (`src/Repository/PdoAuditLogRepository.php`). |
| **Database-level constraints** | `database/init.sql`: foreign keys, `CHECK` constraints, `UNIQUE` indexes, and trigger `trg_users_role_club_scope`. |

---

## 13. Scheduled Tasks (CRON) & Email Delivery (PHPMailer + Mailpit)

### CRON (`bin/cron-cleanup.php`)
The `cron` container runs the schedule from [`docker/cron/crontab`](./docker/cron/crontab) daily at **`03:00`**:

```cron
0 3 * * * /usr/local/bin/php /app/bin/cron-cleanup.php >/dev/null 2>> /app/storage/logs/cron.log
```

The script idempotently removes expired/used tokens from `user_tokens` and `audit_logs` entries older than `CRON_AUDIT_RETENTION_DAYS` (default `90` days):

```bash
docker compose exec -T php php bin/cron-cleanup.php
docker compose exec -T php php bin/cron-cleanup.php --retention-days=90
docker compose exec -T cron crontab -l
cat storage/logs/cron.log
```

### Email (`MailerService` + PHPMailer + Mailpit)
- **Account invitations** created by `PlatformManagementService` and `ClubManagementService` (`/reset-password?selector=...&token=...` link).
- **Password recovery** (`GET/POST /forgot-password`, `GET/POST /reset-password`) with single-use SHA-256 tokens and account enumeration protection.
- Local inbox preview in **Mailpit**: **http://localhost:8025**.

---

## 14. Production Deployment (Criterion #36)

**Live Public URL:** https://pandata-volley.onrender.com/

The repository ships a single-container production setup (Nginx + PHP 8.3 FPM + `postgresql-client` + `composer install --no-dev --optimize-autoloader`):

- [`docker/production/Dockerfile`](./docker/production/Dockerfile)
- [`docker/production/nginx.conf.template`](./docker/production/nginx.conf.template) (listens on `${PORT}`, `server_tokens off`, blocks `/uploads/*.php`, security headers)
- [`docker/production/entrypoint.sh`](./docker/production/entrypoint.sh) (configures port, `uploads`/`logs` directories, and optionally runs idempotent `database/init.sql` when `DB_AUTO_INIT=true`)
- [`render.yaml`](./render.yaml) (**Render Free** Blueprint: Web Service + PostgreSQL 16, `MAIL_PORT=2525`)

**`DATABASE_URL` support:** `src/Config/Database.php` automatically parses `DATABASE_URL` (`postgres://` / `postgresql://`) together with `sslmode` (or `DB_SSLMODE`), while staying fully compatible with local `docker-compose.yaml`.

**Render Free plan notes (`plan: free`):**
- **SMTP on port `2525`:** Render blocks outbound SMTP on ports `25`, `465`, and `587` on free Web Services, so the production Blueprint defaults to `MAIL_PORT=2525` (supported by Mailtrap SMTP with `MAIL_ENCRYPTION=tls`).
- **Cold start:** the free Web Service spins down after 15 minutes of inactivity — the first wake-up takes ~30–60 s.
- **Uploaded files (`/app/public/uploads`):** no persistent disk (`disk:`) is attached on the `free` plan, so newly uploaded avatars and club crests are ephemeral and cleared on container restart/redeploy.
- **Database:** free PostgreSQL 16 instances on Render remain active for 30 days from creation.

**Deploying to Render / Railway / Fly.io:**
1. Push the `main` branch to the remote repository.
2. On **Render**, choose *New → Blueprint* and select `render.yaml` (provisions Web Service and PostgreSQL 16 on the `free` plan).
3. Set the `sync: false` environment variables (`APP_URL`, `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`).
4. Verify `/login` (health check), demo role logins (`Demo1234!`), `/privacy`, YouTube playback, PDF export, image uploads, and email delivery.
