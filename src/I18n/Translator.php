<?php

declare(strict_types=1);

namespace App\I18n;

use App\Enum\UserRole;

final class Translator
{
    /** @var list<string> */
    public const SUPPORTED_LOCALES = ['en', 'pl'];
    public const DEFAULT_LOCALE = 'en';
    public const SESSION_KEY = 'app_locale';
    public const COOKIE_NAME = 'pandata_locale';

    private readonly string $translationsDir;
    private string $locale;
    private readonly string $fallbackLocale;

    /** @var array<string, array<string, string>> */
    private array $catalogs = [];

    /** @var array<string, string>|null */
    private ?array $reverseFallbackMap = null;

    public function __construct(
        string $translationsDir,
        string $locale = self::DEFAULT_LOCALE,
        string $fallbackLocale = self::DEFAULT_LOCALE,
    ) {
        $this->translationsDir = rtrim($translationsDir, '/\\');
        $this->fallbackLocale = self::normalizeLocale($fallbackLocale) ?? self::DEFAULT_LOCALE;
        $this->locale = self::normalizeLocale($locale) ?? $this->fallbackLocale;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        $normalized = self::normalizeLocale($locale);
        if ($normalized !== null) {
            $this->locale = $normalized;
        }
    }

    public function withLocale(string $locale): self
    {
        $clone = clone $this;
        $clone->setLocale($locale);

        return $clone;
    }

    /**
     * @param array<string, string|int|float|bool|null> $params
     */
    public function trans(string $key, array $params = []): string
    {
        $activeCatalog = $this->loadCatalog($this->locale);
        $fallbackCatalog = $this->loadCatalog($this->fallbackLocale);

        $template = $activeCatalog[$key] ?? $fallbackCatalog[$key] ?? $key;

        return $this->interpolate($template, $params);
    }

    /**
     * Translates either a translation key or a known canonical English message.
     *
     * @param array<string, string|int|float|bool|null> $params
     */
    public function translateMessage(string $message, array $params = []): string
    {
        if ($message === '') {
            return '';
        }

        if ($this->has($message, $this->locale) || $this->has($message, $this->fallbackLocale)) {
            return $this->trans($message, $params);
        }

        $reverseMap = $this->getReverseFallbackMap();
        $mappedKey = $reverseMap[$message] ?? null;
        if ($mappedKey !== null) {
            return $this->trans($mappedKey, $params);
        }

        if ($this->locale !== $this->fallbackLocale) {
            $patternTranslated = $this->translateDynamicPattern($message);
            if ($patternTranslated !== null) {
                return $patternTranslated;
            }
        }

        return $this->interpolate($message, $params);
    }

    private function translateDynamicPattern(string $message): ?string
    {
        if (preg_match('/^Uploaded image exceeds the maximum allowed size of ([0-9.]+) MB\.$/', $message, $m) === 1) {
            return $this->trans('validation.upload_too_large', ['max' => $m[1]]);
        }

        if (preg_match('/^Player assigned to P([1-6]) must be an active player in your club\.$/', $message, $m) === 1) {
            return $this->locale === 'pl'
                ? sprintf('Zawodnik przypisany do pozycji P%s musi być aktywnym zawodnikiem Twojego klubu.', $m[1])
                : $message;
        }

        if (preg_match('/^Court positions P1–P6 must contain 6 distinct players \(duplicate in P([1-6])\)\.$/u', $message, $m) === 1) {
            return $this->locale === 'pl'
                ? sprintf('Pozycje boiskowe P1–P6 muszą zawierać 6 różnych zawodników (duplikat na P%s).', $m[1])
                : $message;
        }

        if (preg_match('/^(.+) must be between (\d+) and (\d+) characters\.$/', $message, $m) === 1) {
            return $this->locale === 'pl'
                ? sprintf('%s: długość musi wynosić od %s do %s znaków.', $m[1], $m[2], $m[3])
                : $message;
        }

        if (preg_match('/^(.+) must be a whole number between (\d+) and (\d+)\.$/', $message, $m) === 1) {
            return $this->locale === 'pl'
                ? sprintf('%s: musi być liczbą całkowitą od %s do %s.', $m[1], $m[2], $m[3])
                : $message;
        }

        if (preg_match('/^(.+) cannot exceed (\d+) characters\.$/', $message, $m) === 1) {
            return $this->locale === 'pl'
                ? sprintf('%s: nie może przekraczać %s znaków.', $m[1], $m[2])
                : $message;
        }

        if (preg_match('/^Query parameter "([^"]+)" must be (.+)\.$/', $message, $m) === 1) {
            return $this->locale === 'pl'
                ? sprintf('Nieprawidłowa wartość parametru zapytania „%s”.', $m[1])
                : $message;
        }

        return null;
    }

    public function has(string $key, ?string $locale = null): bool
    {
        $targetLocale = $locale !== null ? (self::normalizeLocale($locale) ?? $this->locale) : $this->locale;
        $catalog = $this->loadCatalog($targetLocale);

        return array_key_exists($key, $catalog);
    }

    /**
     * Exports all translation keys starting with a prefix (e.g. "js.") merged over fallback locale.
     *
     * @return array<string, string>
     */
    public function exportPrefix(string $prefix): array
    {
        $fallback = $this->loadCatalog($this->fallbackLocale);
        $active = $this->loadCatalog($this->locale);
        $result = [];

        foreach ($fallback as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $shortKey = substr($key, strlen($prefix));
                $result[$shortKey] = $value;
            }
        }

        foreach ($active as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $shortKey = substr($key, strlen($prefix));
                $result[$shortKey] = $value;
            }
        }

        return $result;
    }

    public function roleLabel(UserRole $role): string
    {
        return $this->trans('role.' . $role->value);
    }

    public function consoleLabel(UserRole $role): string
    {
        return $this->trans('console.' . $role->value);
    }

    public function weekdayShort(int $isoDayOfWeek): string
    {
        $map = $this->locale === 'pl'
            ? [1 => 'PON', 2 => 'WT', 3 => 'ŚR', 4 => 'CZW', 5 => 'PT', 6 => 'SOB', 7 => 'NDZ']
            : [1 => 'MON', 2 => 'TUE', 3 => 'WED', 4 => 'THU', 5 => 'FRI', 6 => 'SAT', 7 => 'SUN'];

        return $map[$isoDayOfWeek] ?? 'DAY';
    }

    public function weekdayLetter(int $isoDayOfWeek): string
    {
        $map = $this->locale === 'pl'
            ? [1 => 'P', 2 => 'W', 3 => 'Ś', 4 => 'C', 5 => 'P', 6 => 'S', 7 => 'N']
            : [1 => 'M', 2 => 'T', 3 => 'W', 4 => 'T', 5 => 'F', 6 => 'S', 7 => 'S'];

        return $map[$isoDayOfWeek] ?? 'D';
    }

    public function monthName(int $month): string
    {
        $map = $this->locale === 'pl'
            ? [
                1 => 'Styczeń', 2 => 'Luty', 3 => 'Marzec', 4 => 'Kwiecień',
                5 => 'Maj', 6 => 'Czerwiec', 7 => 'Lipiec', 8 => 'Sierpień',
                9 => 'Wrzesień', 10 => 'Październik', 11 => 'Listopad', 12 => 'Grudzień',
            ]
            : [
                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
            ];

        return $map[$month] ?? '';
    }

    public function monthShort(int $month): string
    {
        $map = $this->locale === 'pl'
            ? [
                1 => 'sty', 2 => 'lut', 3 => 'mar', 4 => 'kwi',
                5 => 'maj', 6 => 'cze', 7 => 'lip', 8 => 'sie',
                9 => 'wrz', 10 => 'paź', 11 => 'lis', 12 => 'gru',
            ]
            : [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug',
                9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
            ];

        return $map[$month] ?? '';
    }

    public function formatMonthYear(\DateTimeInterface $date): string
    {
        return sprintf('%s %s', $this->monthName((int) $date->format('n')), $date->format('Y'));
    }

    public function formatShortMonthYear(\DateTimeInterface $date): string
    {
        return mb_strtoupper(sprintf('%s %s', $this->monthShort((int) $date->format('n')), $date->format('Y')));
    }

    public function formatShortMonthDay(\DateTimeInterface $date): string
    {
        $month = $this->monthShort((int) $date->format('n'));
        $day = $date->format('j');

        return $this->locale === 'pl'
            ? sprintf('%s %s', $day, $month)
            : sprintf('%s %s', $month, $day);
    }

    public function formatDisplayDate(\DateTimeInterface $date): string
    {
        $month = $this->monthShort((int) $date->format('n'));
        $day = $date->format('j');
        $year = $date->format('Y');

        return $this->locale === 'pl'
            ? sprintf('%s %s %s', $day, $month, $year)
            : sprintf('%s %s, %s', $month, $day, $year);
    }

    public function formatWeekRange(\DateTimeInterface $start, \DateTimeInterface $end): string
    {
        $sm = (int) $start->format('n');
        $em = (int) $end->format('n');
        $sy = $start->format('Y');
        $ey = $end->format('Y');
        $sd = $start->format('j');
        $ed = $end->format('j');

        if ($this->locale === 'pl') {
            if ($sm === $em && $sy === $ey) {
                return sprintf('%s–%s %s %s', $sd, $ed, $this->monthShort($sm), $sy);
            }
            if ($sy === $ey) {
                return sprintf('%s %s – %s %s %s', $sd, $this->monthShort($sm), $ed, $this->monthShort($em), $sy);
            }

            return sprintf('%s %s %s – %s %s %s', $sd, $this->monthShort($sm), $sy, $ed, $this->monthShort($em), $ey);
        }

        if ($sm === $em && $sy === $ey) {
            return sprintf('%s %s – %s, %s', $this->monthShort($sm), $sd, $ed, $sy);
        }
        if ($sy === $ey) {
            return sprintf('%s %s – %s %s, %s', $this->monthShort($sm), $sd, $this->monthShort($em), $ed, $sy);
        }

        return sprintf('%s %s, %s – %s %s, %s', $this->monthShort($sm), $sd, $sy, $this->monthShort($em), $ed, $ey);
    }

    public static function normalizeLocale(?string $locale): ?string
    {
        if ($locale === null) {
            return null;
        }

        $trimmed = strtolower(trim($locale));
        if ($trimmed === '') {
            return null;
        }

        $normalized = str_replace('_', '-', $trimmed);
        if (in_array($normalized, self::SUPPORTED_LOCALES, true)) {
            return $normalized;
        }

        $primary = explode('-', $normalized, 2)[0];
        if (in_array($primary, self::SUPPORTED_LOCALES, true)) {
            return $primary;
        }

        return null;
    }

    public static function parseAcceptLanguage(?string $header): ?string
    {
        if ($header === null || trim($header) === '') {
            return null;
        }

        $candidates = [];
        $parts = explode(',', $header);
        foreach ($parts as $index => $part) {
            $segments = explode(';', trim($part));
            $tag = trim($segments[0] ?? '');
            if ($tag === '' || $tag === '*') {
                continue;
            }

            $quality = 1.0;
            for ($i = 1, $count = count($segments); $i < $count; $i++) {
                $param = trim($segments[$i]);
                if (preg_match('/^q\s*=\s*([0-9]+(?:\.[0-9]+)?)$/i', $param, $match) === 1) {
                    $quality = (float) $match[1];
                    break;
                }
            }

            if ($quality <= 0.0) {
                continue;
            }

            $normalized = self::normalizeLocale($tag);
            if ($normalized !== null) {
                $candidates[] = [
                    'locale' => $normalized,
                    'quality' => $quality,
                    'index' => $index,
                ];
            }
        }

        if ($candidates === []) {
            return null;
        }

        usort(
            $candidates,
            static function (array $a, array $b): int {
                if ($a['quality'] === $b['quality']) {
                    return $a['index'] <=> $b['index'];
                }

                return $b['quality'] <=> $a['quality'];
            }
        );

        return $candidates[0]['locale'];
    }

    public static function resolveLocale(
        ?string $sessionLocale,
        ?string $cookieLocale,
        ?string $userLocale,
        ?string $acceptLanguage,
    ): string {
        foreach ([$sessionLocale, $cookieLocale, $userLocale] as $candidate) {
            $normalized = self::normalizeLocale($candidate);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        $fromHeader = self::parseAcceptLanguage($acceptLanguage);
        if ($fromHeader !== null) {
            return $fromHeader;
        }

        return self::DEFAULT_LOCALE;
    }

    /**
     * @return array<string, string>
     */
    private function loadCatalog(string $locale): array
    {
        if (array_key_exists($locale, $this->catalogs)) {
            return $this->catalogs[$locale];
        }

        $file = $this->translationsDir . '/' . $locale . '.php';
        if (!is_file($file)) {
            $this->catalogs[$locale] = [];
            return [];
        }

        /** @var mixed $loaded */
        $loaded = require $file;
        if (!is_array($loaded)) {
            $this->catalogs[$locale] = [];
            return [];
        }

        $normalized = [];
        foreach ($loaded as $key => $value) {
            if (is_string($key) && is_scalar($value)) {
                $normalized[$key] = (string) $value;
            }
        }

        $this->catalogs[$locale] = $normalized;

        return $normalized;
    }

    /**
     * @return array<string, string>
     */
    private function getReverseFallbackMap(): array
    {
        if ($this->reverseFallbackMap !== null) {
            return $this->reverseFallbackMap;
        }

        $map = [];
        foreach ($this->loadCatalog($this->fallbackLocale) as $key => $value) {
            if (
                $value !== ''
                && !array_key_exists($value, $map)
                && (
                    str_starts_with($key, 'validation.')
                    || str_starts_with($key, 'error.')
                    || str_starts_with($key, 'auth.error.')
                    || str_starts_with($key, 'flash.')
                )
            ) {
                $map[$value] = $key;
            }
        }

        $this->reverseFallbackMap = $map;

        return $map;
    }

    /**
     * @param array<string, string|int|float|bool|null> $params
     */
    private function interpolate(string $template, array $params): string
    {
        if ($params === []) {
            return $template;
        }

        $replacements = [];
        foreach ($params as $name => $value) {
            $replacements[':' . $name] = (string) ($value ?? '');
        }

        return strtr($template, $replacements);
    }
}
