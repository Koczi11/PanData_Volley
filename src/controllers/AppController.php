<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\RedirectException;
use App\Http\Request;
use App\I18n\Translator;
use App\Security\CsrfTokenManager;

abstract class AppController
{
    private ?Translator $viewTranslator = null;
    private ?CsrfTokenManager $viewCsrf = null;
    private ?Request $viewRequest = null;

    public function setViewContext(
        Translator $translator,
        CsrfTokenManager $csrf,
        Request $request,
    ): void {
        $this->viewTranslator = $translator;
        $this->viewCsrf = $csrf;
        $this->viewRequest = $request;
    }

    protected function trans(string $key, array $params = []): string
    {
        if ($this->viewTranslator === null) {
            return $key;
        }

        return $this->viewTranslator->trans($key, $params);
    }

    protected function transMsg(string $message, array $params = []): string
    {
        if ($this->viewTranslator === null) {
            return $message;
        }

        return $this->viewTranslator->translateMessage($message, $params);
    }

    protected function currentLocale(): string
    {
        return $this->viewTranslator?->getLocale() ?? Translator::DEFAULT_LOCALE;
    }

    /**
     * @param array<string, mixed> $variables
     */
    protected function render(string $template, array $variables = [], int $statusCode = 200): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/public/views';
        $templatePath = $viewsPath . '/' . $template . '.html.php';
        $layoutPath = $viewsPath . '/layout.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        $translator = $this->viewTranslator;
        $currentLocale = $translator?->getLocale() ?? Translator::DEFAULT_LOCALE;
        $t = static fn (string $key, array $params = []): string => $translator !== null
            ? $translator->trans($key, $params)
            : $key;
        $tMsg = static fn (string $message, array $params = []): string => $translator !== null
            ? $translator->translateMessage($message, $params)
            : $message;
        $localeCsrfToken = $this->viewCsrf?->getToken(LocaleController::CSRF_TOKEN_ID) ?? '';
        $currentRequestUri = $this->viewRequest !== null && $this->viewRequest->uri !== ''
            ? $this->viewRequest->uri
            : '/';
        $jsTranslations = $translator?->exportPrefix('js.') ?? [];

        $sharedVariables = [
            'translator' => $translator,
            't' => $t,
            'tMsg' => $tMsg,
            'currentLocale' => $currentLocale,
            'pageLang' => $currentLocale,
            'localeCsrfToken' => $localeCsrfToken,
            'currentRequestUri' => $currentRequestUri,
            'jsTranslations' => $jsTranslations,
        ];

        $merged = array_merge($variables, $sharedVariables);
        // Preserve explicit pageLang only when caller intentionally sets something non-empty AND translator is absent.
        if ($translator === null && isset($variables['pageLang']) && is_string($variables['pageLang'])) {
            $merged['pageLang'] = $variables['pageLang'];
        }

        http_response_code($statusCode);
        extract($merged, EXTR_SKIP);

        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        require $layoutPath;
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        echo $encoded !== false ? $encoded : '{}';
    }

    protected function redirect(string $path, int $statusCode = 302): never
    {
        throw new RedirectException($path, $statusCode);
    }
}
