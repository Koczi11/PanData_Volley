<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class TranslatorTest extends TestCase
{
    private string $translationsDir;

    protected function setUp(): void
    {
        $this->translationsDir = dirname(__DIR__, 2) . '/translations';
    }

    public function testEnglishAndPolishCatalogsHaveExactKeyParity(): void
    {
        /** @var array<string, string> $en */
        $en = require $this->translationsDir . '/en.php';
        /** @var array<string, string> $pl */
        $pl = require $this->translationsDir . '/pl.php';

        $missingInPl = array_diff(array_keys($en), array_keys($pl));
        $missingInEn = array_diff(array_keys($pl), array_keys($en));

        self::assertSame([], array_values($missingInPl), 'Keys missing in pl.php');
        self::assertSame([], array_values($missingInEn), 'Keys missing in en.php');

        foreach ($en as $key => $value) {
            self::assertNotSame('', trim($value), sprintf('Empty EN translation for %s', $key));
        }
        foreach ($pl as $key => $value) {
            self::assertNotSame('', trim($value), sprintf('Empty PL translation for %s', $key));
        }
    }

    public function testInterpolatesParametersAndFallsBack(): void
    {
        $translator = new Translator($this->translationsDir, 'pl');

        self::assertSame('Witaj, Anna', $translator->trans('home.welcome', ['name' => 'Anna']));
        self::assertSame('unknown.sample.key', $translator->trans('unknown.sample.key'));
        self::assertSame('Nieprawidłowy lub wygasły token CSRF.', $translator->translateMessage('Invalid or expired CSRF token.'));
    }

    public function testResolveLocaleRespectsPriorityOrder(): void
    {
        self::assertSame('pl', Translator::resolveLocale('pl', 'en', 'en', 'en-US'));
        self::assertSame('en', Translator::resolveLocale(null, 'en', 'pl', 'pl-PL'));
        self::assertSame('pl', Translator::resolveLocale(null, null, 'pl', 'en-US'));
        self::assertSame('pl', Translator::resolveLocale(null, null, null, 'en;q=0.4, pl-PL;q=0.9'));
        self::assertSame('en', Translator::resolveLocale(null, null, null, 'de-DE, fr-FR;q=0.8'));
    }

    public function testWithLocaleDoesNotMutateOriginalInstance(): void
    {
        $translator = new Translator($this->translationsDir, 'en');
        $polish = $translator->withLocale('pl');

        self::assertSame('en', $translator->getLocale());
        self::assertSame('pl', $polish->getLocale());
        self::assertSame('Sign In', $translator->trans('auth.heading'));
        self::assertSame('Zaloguj się', $polish->trans('auth.heading'));
    }
}
