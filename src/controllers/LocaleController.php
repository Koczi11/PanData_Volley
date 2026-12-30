<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\BadRequestException;
use App\Http\Request;
use App\I18n\Translator;
use App\Repository\UserRepositoryInterface;
use App\Security\AuthService;
use App\Security\CsrfTokenManager;
use App\Security\SessionInterface;

final class LocaleController extends AppController
{
    public const CSRF_TOKEN_ID = 'locale_switch';

    public function __construct(
        private readonly Request $request,
        private readonly SessionInterface $session,
        private readonly CsrfTokenManager $csrf,
        private readonly Translator $translator,
        private readonly AuthService $auth,
        private readonly UserRepositoryInterface $users,
    ) {
    }

    public function switchLocale(): void
    {
        $submittedToken = $this->request->header('x-csrf-token');
        $rawLocale = null;
        $redirectTo = null;

        $contentType = strtolower((string) $this->request->header('content-type', ''));
        if (str_contains($contentType, 'application/json')) {
            $payload = $this->request->jsonBody();
            $submittedToken ??= isset($payload['_csrf_token']) && is_string($payload['_csrf_token'])
                ? $payload['_csrf_token']
                : null;
            $rawLocale = isset($payload['locale']) && is_string($payload['locale'])
                ? $payload['locale']
                : null;
            $redirectTo = isset($payload['redirect_to']) && is_string($payload['redirect_to'])
                ? $payload['redirect_to']
                : null;
        } else {
            $submittedToken ??= $this->request->postString('_csrf_token');
            $rawLocale = $this->request->postString('locale');
            $redirectTo = $this->request->postString('redirect_to');
        }

        $this->csrf->assertValid($submittedToken, self::CSRF_TOKEN_ID);

        $normalized = Translator::normalizeLocale($rawLocale);
        if ($normalized === null || !in_array($normalized, Translator::SUPPORTED_LOCALES, true)) {
            throw new BadRequestException($this->translator->trans('error.message.invalid_locale'));
        }

        $this->session->set(Translator::SESSION_KEY, $normalized);
        $this->translator->setLocale($normalized);

        if (!headers_sent()) {
            setcookie(Translator::COOKIE_NAME, $normalized, [
                'expires' => time() + 31536000,
                'path' => '/',
                'domain' => '',
                'secure' => $this->session->isSecure(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        $user = $this->auth->currentUser(
            $this->request->cookie(AuthService::REMEMBER_COOKIE_NAME),
            $this->request->clientIp,
        );
        if ($user !== null) {
            $this->users->updatePreferredLocale($user->id, $normalized);
        }

        if ($this->request->expectsJson()) {
            $this->json([
                'ok' => true,
                'locale' => $normalized,
            ]);
            return;
        }

        $target = $this->sanitizeRedirectTarget($redirectTo);
        $this->redirect($target, 303);
    }

    private function sanitizeRedirectTarget(?string $redirectTo): string
    {
        if ($this->isSafeRelativePath($redirectTo)) {
            return (string) $redirectTo;
        }

        $referer = $this->request->header('referer');
        if ($referer !== null && $referer !== '') {
            $parsed = parse_url($referer);
            if (is_array($parsed)) {
                $path = isset($parsed['path']) && is_string($parsed['path']) ? $parsed['path'] : '';
                $query = isset($parsed['query']) && is_string($parsed['query']) && $parsed['query'] !== ''
                    ? '?' . $parsed['query']
                    : '';
                $candidate = $path . $query;
                if ($this->isSafeRelativePath($candidate)) {
                    return $candidate;
                }
            }
        }

        return '/';
    }

    private function isSafeRelativePath(?string $path): bool
    {
        if ($path === null) {
            return false;
        }

        $trimmed = trim($path);
        if ($trimmed === '' || !str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return false;
        }

        return preg_match('/[\r\n\0]/', $trimmed) !== 1;
    }
}
