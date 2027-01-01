# Raport dostępności WCAG 2.1 AA i responsywności — PanData Volley

- **Data audytu:** `2027-01-01`
- **Zakres:** 20 kluczowych widoków (6 profili dostępu: gość, `super_admin`, `admin`, `coach`, `analyst`, `player`) w obu motywach (**Light** i **Dark**)
- **Standard:** WCAG 2.1 poziom **AA**
- **Narzędzia:** Google Lighthouse (Chromium), `axe-core` (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`), automatyczny audyt viewportów (`375px`, `768px`, `1440px`), testy klawiatury (`Tab`, `:focus-visible`, `Escape` na modalach)
- **Surowe wyniki:** [audit-results.json](./audit-results.json)

---

## 1. Podsumowanie przed vs po poprawkach (`axe-core` + Responsywność)

| Metryka | Przed poprawkami (Baseline) | Po poprawkach (Final) |
|---|---:|---:|
| Przebadane widoki (6 ról) | 20 | 20 |
| Kombinacje widok × viewport (`375px`, `768px`, `1440px`) | 60 | 60 |
| Przepełnienia poziome (`scrollWidth > innerWidth`) | 1 (`/platform` @ `375px`: `256px`) | **0** |
| Grupy naruszeń `axe-core` (Light + Dark) | 78 | **0** |
| Łączna liczba instancji naruszeń `axe-core` | 397 | **0** |
| Błędy zamykania modali klawiszem `Escape` | 0 / 3 | **0 / 3** |
| Obrazy bez atrybutu `alt` | 0 | **0** |
| `<iframe>` bez atrybutu `title` | 0 | **0** |
| Przycięte elementy nawigacji / nagłówka | 0 | **0** |

---

## 2. Wyniki Google Lighthouse (Desktop `1440×900`)

| Widok | URL | Accessibility | Best Practices | SEO | Niezdane audyty Accessibility |
|---|---|---:|---:|---:|---|
| Logowanie | `/login` | **100** | 100 | 91 | brak |
| Super Admin Overview | `/platform` | **100** | 100 | 91 | brak |
| Club Admin — Klub | `/admin/club` | **100** | 100 | 91 | brak |
| Mecze i wideo YouTube | `/analyst/matches/1` | **100** | 96* | 91 | brak |
| Raport analizy meczu | `/analyst/analytics/1/report` | **100** | 77* | 91 | brak |

\* Niższy wynik *Best Practices* na widokach z osadzonym odtwarzaczem `youtube-nocookie.com` wynika wyłącznie z ciasteczek/logów zewnętrznego `<iframe>` YouTube.

![Lighthouse Accessibility Report](./lighthouse-accessibility.png)

---

## 3. Lista wykrytych i naprawionych problemów

### 3.1 Kontrast kolorów (WCAG 1.4.3)
- **Motyw jasny (`public/css/style.css`):**
  - `--color-muted`: `#667085` → `#596377` (poprawa z `4.43:1` na `#eef2f7` do **`5.37:1`**, a na `#ffffff` do **`6.04:1`**).
  - `--color-primary`: `#DE5035` → `#C53E25` (tekst `#ffffff` na przyciskach: z `3.96:1` do **`5.13:1`**).
  - `--color-primary-hover`: `#C53E25` → `#A9321C` (`6.65:1` z `#ffffff`).
  - `--color-accent-text`: `#DE5035` → `#B8371E` (aktywne linki/zakładki: z `3.52:1` na `#eef2f7` do **`5.18:1`**, na `#fbeae7` do **`5.00:1`**, na `#f3e3e3` do **`4.69:1`**).
- **Motyw ciemny (`public/css/style.css`, `matches.css`, `app-shell.css`, `login.css`):**
  - `--color-primary`: `#DE5035` → `#E45D42` (tekst `#16191D` na przyciskach: z `4.45:1` do **`4.99:1`**), hover `#EA7259` (**`5.92:1`**).
  - Ujednolicono kolor tekstu przycisków `.matches-btn--primary` i `.error-card__link` w trybie ciemnym na `#16191D` (zamiast `#ffffff` na `#DE5035` = `3.95:1`).
  - Badge `.workspace-banner__badge`, linki/błędy `.auth-field-error`, `.auth-role-option`, `.platform-breadcrumb a:hover` i `.matches-btn--secondary:hover` przeniesiono z `var(--color-primary)` na `var(--color-accent-text)` (**`6.99–7.63:1`** na ciemnych tłach).
- **Elementy wygaszane przez `opacity` (`home.css`, `schedule.css`, `profile.css`):**
  - Usunięto `opacity: 0.55` z `.home-day-col__empty`, `.schedule-day-col__empty` oraz `.schedule-month-cell.is-outside` (dni spoza bieżącego miesiąca odróżnia tło `--color-surface-muted` przy zachowaniu kontrastu **`>= 5.37:1`**).
  - Zmieniono kolor etykiety `.schedule-month-pill--gym .schedule-month-pill__meta` w trybie ciemnym z `#52B788` (wygaszonego wcześniej przez `opacity`) na `#74C69D` (**`7.72:1`**).
  - Usunięto `opacity: 0.88` z `.profile-avatar-submit` (pełny kontrast `4.99–5.13:1`).

### 3.2 Zgodność etykiety wizualnej z nazwą dostępną (WCAG 2.5.3 — `label-content-name-mismatch`)
- `translations/en.php` i `translations/pl.php`: uzupełniono `lang.switch_to_pl` i `lang.switch_to_en` prefiksami `PL — ...` oraz `EN — ...`, aby widoczny tekst przycisku zawierał się w `aria-label`.
- `public/views/partials/app-navbar.html.php`: dla avatara bez zdjęcia do `aria-label` dołączane są widoczne inicjały użytkownika (np. `MK — Account profile: Marek Kowalski (Super Admin)`).

### 3.3 Nawigacja klawiaturą, skip-link i punkty orientacyjne (WCAG 2.4.1, 2.4.7)
- Dodano globalny link **Skip to main content / Przejdź do głównej treści** (`.skip-link`) w `public/views/layout.html.php` oraz tłumaczenie `common.skip_to_content` w `en.php` i `pl.php`.
- Dodano globalny, dobrze widoczny styl `:focus-visible` w `public/css/style.css` dla wszystkich elementów interaktywnych.
- Uzupełniono brakujący atrybut `id="main-content"` w 11 szablonach `<main>` (`login`, `forgot-password`, `reset-password`, `errors/_error-card`, 6 widoków `platform/*`, `shared/section`).

### 3.4 Responsywność (Criterion #17)
- `public/css/platform.css`: naprawiono przepełnienie poziome **`256px`** na `/platform` w widoku mobilnym (`375px`) poprzez zmianę `grid-template-columns: 1fr` na `minmax(0, 1fr)` w `.platform-grid-2` oraz dodanie `min-width: 0` do `.platform-grid-2`, `.platform-card` i `.platform-table-wrap`.

---

## 4. Macierz responsywności (po poprawkach)

| Rola | Ścieżka | `375px` (Mobile) | `768px` (Tablet) | `1440px` (Desktop) | `skip-link` / `#main-content` |
|---|---|---:|---:|---:|---|
| Guest | `/login` | 0 px | 0 px | 0 px | Tak / Tak |
| Guest | `/forgot-password` | 0 px | 0 px | 0 px | Tak / Tak |
| Super Admin | `/platform` | 0 px | 0 px | 0 px | Tak / Tak |
| Super Admin | `/platform/clubs` | 0 px | 0 px | 0 px | Tak / Tak |
| Super Admin | `/platform/audit` | 0 px | 0 px | 0 px | Tak / Tak |
| Club Admin | `/admin` | 0 px | 0 px | 0 px | Tak / Tak |
| Club Admin | `/admin/club` | 0 px | 0 px | 0 px | Tak / Tak |
| Club Admin | `/admin/accounts` | 0 px | 0 px | 0 px | Tak / Tak |
| Coach | `/coach` | 0 px | 0 px | 0 px | Tak / Tak |
| Coach | `/coach/schedule` | 0 px | 0 px | 0 px | Tak / Tak |
| Coach | `/coach/schedule?view=month` | 0 px | 0 px | 0 px | Tak / Tak |
| Coach | `/coach/players` | 0 px | 0 px | 0 px | Tak / Tak |
| Analyst | `/analyst/matches` | 0 px | 0 px | 0 px | Tak / Tak |
| Analyst | `/analyst/matches/1` | 0 px | 0 px | 0 px | Tak / Tak |
| Analyst | `/analyst/analytics` | 0 px | 0 px | 0 px | Tak / Tak |
| Analyst | `/analyst/analytics/1/studio` | 0 px | 0 px | 0 px | Tak / Tak |
| Analyst | `/analyst/analytics/1/report` | 0 px | 0 px | 0 px | Tak / Tak |
| Player | `/player` | 0 px | 0 px | 0 px | Tak / Tak |
| Player | `/player/analytics/1/report` | 0 px | 0 px | 0 px | Tak / Tak |
| Player | `/player/profile` | 0 px | 0 px | 0 px | Tak / Tak |

---

## 5. Testy obsługi modali klawiaturą (`Escape`)

| Rola | Widok | Modal | Otwarcie | Zamknięcie `Escape` |
|---|---|---|---|---|
| Club Admin | `/admin/accounts` | `#account-modal` | PASS | PASS |
| Coach | `/coach/schedule` | `#schedule-modal` | PASS | PASS |
| Analyst | `/analyst/analytics/1/studio` | `[data-setup-modal]` | PASS | PASS |
