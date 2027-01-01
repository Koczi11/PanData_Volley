<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\BadRequestException;
use App\Http\Request;
use App\Security\AccessGuard;
use App\Security\AuthService;
use App\Security\CsrfTokenManager;
use App\Security\SessionInterface;
use App\Service\PasswordResetService;
use App\Service\PasswordResetValidationException;

final class SecurityController extends AppController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly CsrfTokenManager $csrf,
        private readonly SessionInterface $session,
        private readonly AccessGuard $guard,
        private readonly Request $request,
        private readonly ?PasswordResetService $passwordReset = null,
    ) {
    }

    public function login(): void
    {
        $this->session->sendNoCacheHeaders();

        $user = $this->auth->currentUser(
            $this->request->cookie(AuthService::REMEMBER_COOKIE_NAME),
            $this->request->clientIp,
        );

        if ($user !== null) {
            $this->redirect($user->role->homePath());
        }

        $flashSuccess = $this->session->consumeFlash('auth_flash_success');
        $this->renderLogin(
            flashSuccess: is_string($flashSuccess) ? $flashSuccess : null,
        );
    }

    public function authenticate(): void
    {
        $this->session->sendNoCacheHeaders();

        $this->csrf->assertValid($this->request->postString('_csrf_token'), 'login');

        $role = trim($this->request->postString('role'));
        $email = trim($this->request->postString('email'));
        $password = $this->request->postString('password');
        $rememberSession = $this->request->postBool('remember_session');

        $result = $this->auth->authenticate(
            selectedRole: $role,
            email: $email,
            password: $password,
            remember: $rememberSession,
            ipAddress: $this->request->clientIp,
        );

        if (!$result->success || $result->user === null) {
            $this->renderLogin(
                errorMessage: $this->transMsg($result->errorMessage ?? 'Authentication failed.'),
                selectedRole: $role,
                enteredEmail: $email,
                rememberSession: $rememberSession,
                statusCode: 401,
            );
            return;
        }

        $this->redirect($result->user->role->homePath(), 303);
    }

    public function logout(): void
    {
        $this->session->sendNoCacheHeaders();
        $this->csrf->assertValid($this->request->postString('_csrf_token'), 'logout');

        $this->auth->logout(
            $this->request->cookie(AuthService::REMEMBER_COOKIE_NAME),
            $this->request->clientIp,
        );

        $this->redirect('/', 303);
    }

    public function forgotPassword(): void
    {
        $this->session->sendNoCacheHeaders();
        $flashSuccess = $this->session->consumeFlash('forgot_password_flash_success');

        $this->render('forgot-password', [
            'pageTitle' => $this->trans('auth.forgot_title'),
            'pageLang' => $this->currentLocale(),
            'csrfToken' => $this->csrf->getToken('forgot_password'),
            'enteredEmail' => '',
            'formErrors' => [],
            'errorMessage' => null,
            'flashSuccess' => is_string($flashSuccess) ? $flashSuccess : null,
            'hideDefaultThemeToggle' => true,
            'bodyClass' => 'is-auth-page',
        ]);
    }

    public function sendPasswordReset(): void
    {
        $this->session->sendNoCacheHeaders();
        $this->csrf->assertValid($this->request->postString('_csrf_token'), 'forgot_password');

        if ($this->passwordReset === null) {
            throw new \RuntimeException('Password reset service is not configured.');
        }

        $email = trim($this->request->postString('email'));

        try {
            $this->passwordReset->requestReset(
                email: $email,
                ipAddress: $this->request->clientIp,
                preferredLocale: $this->currentLocale(),
            );
        } catch (PasswordResetValidationException $exception) {
            $this->render('forgot-password', [
                'pageTitle' => $this->trans('auth.forgot_title'),
                'pageLang' => $this->currentLocale(),
                'csrfToken' => $this->csrf->getToken('forgot_password'),
                'enteredEmail' => $email,
                'formErrors' => array_map(fn (string $m): string => $this->transMsg($m), $exception->errors),
                'errorMessage' => $this->transMsg($exception->getMessage()),
                'flashSuccess' => null,
                'hideDefaultThemeToggle' => true,
                'bodyClass' => 'is-auth-page',
            ], 422);
            return;
        }

        $this->session->flash(
            'forgot_password_flash_success',
            $this->trans('auth.forgot_sent_message')
        );
        $this->redirect('/forgot-password', 303);
    }

    public function resetPassword(): void
    {
        $this->session->sendNoCacheHeaders();
        if ($this->passwordReset === null) {
            throw new \RuntimeException('Password reset service is not configured.');
        }

        $selector = trim((string) ($this->request->queryString('selector', '') ?? ''));
        $token = trim((string) ($this->request->queryString('token', '') ?? ''));
        $verified = $this->passwordReset->verifyToken($selector, $token);

        $this->render('reset-password', [
            'pageTitle' => $this->trans('auth.reset_title'),
            'pageLang' => $this->currentLocale(),
            'csrfToken' => $this->csrf->getToken('reset_password'),
            'tokenValid' => $verified !== null,
            'selector' => $selector,
            'token' => $token,
            'accountEmail' => $verified !== null ? $verified['user']->email : '',
            'formErrors' => [],
            'errorMessage' => null,
            'hideDefaultThemeToggle' => true,
            'bodyClass' => 'is-auth-page',
        ], $verified !== null ? 200 : 400);
    }

    public function processPasswordReset(): void
    {
        $this->session->sendNoCacheHeaders();
        $this->csrf->assertValid($this->request->postString('_csrf_token'), 'reset_password');

        if ($this->passwordReset === null) {
            throw new \RuntimeException('Password reset service is not configured.');
        }

        $selector = trim($this->request->postString('selector'));
        $token = trim($this->request->postString('token'));
        $newPassword = $this->request->postString('password');
        $confirmPassword = $this->request->postString('password_confirmation');

        $verified = $this->passwordReset->verifyToken($selector, $token);
        if ($verified === null) {
            $this->render('reset-password', [
                'pageTitle' => $this->trans('auth.reset_title'),
                'pageLang' => $this->currentLocale(),
                'csrfToken' => $this->csrf->getToken('reset_password'),
                'tokenValid' => false,
                'selector' => '',
                'token' => '',
                'accountEmail' => '',
                'formErrors' => [],
                'errorMessage' => $this->trans('auth.reset_invalid_message'),
                'hideDefaultThemeToggle' => true,
                'bodyClass' => 'is-auth-page',
            ], 400);
            return;
        }

        try {
            $this->passwordReset->completeReset(
                selector: $selector,
                validator: $token,
                newPassword: $newPassword,
                confirmPassword: $confirmPassword,
                ipAddress: $this->request->clientIp,
            );
        } catch (PasswordResetValidationException $exception) {
            $this->render('reset-password', [
                'pageTitle' => $this->trans('auth.reset_title'),
                'pageLang' => $this->currentLocale(),
                'csrfToken' => $this->csrf->getToken('reset_password'),
                'tokenValid' => true,
                'selector' => $selector,
                'token' => $token,
                'accountEmail' => $verified['user']->email,
                'formErrors' => array_map(fn (string $m): string => $this->transMsg($m), $exception->errors),
                'errorMessage' => $this->transMsg($exception->getMessage()),
                'hideDefaultThemeToggle' => true,
                'bodyClass' => 'is-auth-page',
            ], 422);
            return;
        } catch (BadRequestException) {
            $this->render('reset-password', [
                'pageTitle' => $this->trans('auth.reset_title'),
                'pageLang' => $this->currentLocale(),
                'csrfToken' => $this->csrf->getToken('reset_password'),
                'tokenValid' => false,
                'selector' => '',
                'token' => '',
                'accountEmail' => '',
                'formErrors' => [],
                'errorMessage' => $this->trans('auth.reset_invalid_message'),
                'hideDefaultThemeToggle' => true,
                'bodyClass' => 'is-auth-page',
            ], 400);
            return;
        }

        $this->csrf->regenerateToken('reset_password');
        $this->session->flash('auth_flash_success', $this->trans('auth.reset_success'));
        $this->redirect('/login', 303);
    }

    public function privacy(): void
    {
        $user = $this->auth->currentUser(
            $this->request->cookie(AuthService::REMEMBER_COOKIE_NAME),
            $this->request->clientIp,
        );

        $backHref = $user !== null ? $user->role->homePath() : '/login';
        $backLabel = $user !== null
            ? $this->trans('nav.back_to_workspace')
            : $this->trans('auth.back_to_sign_in');

        $this->render('privacy', [
            'pageTitle' => $this->trans('privacy.page_title'),
            'pageLang' => $this->currentLocale(),
            'backHref' => $backHref,
            'backLabel' => $backLabel,
            'hideDefaultThemeToggle' => true,
            'bodyClass' => 'is-auth-page',
        ]);
    }

    public function me(): void
    {
        $user = $this->guard->requireAuthenticated(redirectBrowser: false);

        $this->json([
            'user' => $user->toPublicArray(),
        ]);
    }

    private function renderLogin(
        ?string $errorMessage = null,
        ?string $flashSuccess = null,
        string $selectedRole = '',
        string $enteredEmail = '',
        bool $rememberSession = false,
        int $statusCode = 200,
    ): void {
        $this->render('login', [
            'pageTitle' => $this->trans('auth.title'),
            'pageLang' => $this->currentLocale(),
            'heroTitle' => $this->trans('auth.hero_title'),
            'errorMessage' => $errorMessage,
            'flashSuccess' => $flashSuccess,
            'selectedRole' => $selectedRole,
            'enteredEmail' => $enteredEmail,
            'rememberSession' => $rememberSession,
            'csrfToken' => $this->csrf->getToken('login'),
            'hideDefaultThemeToggle' => true,
            'bodyClass' => 'is-auth-page',
        ], $statusCode);
    }
}
