<?php

declare(strict_types=1);

namespace App\Service;

use App\Config\Env;
use App\I18n\Translator;
use PHPMailer\PHPMailer\PHPMailer;

final class MailerService implements MailerInterface
{
    public function __construct(
        private readonly Env $env,
        private readonly Translator $translator,
    ) {
    }

    public function buildAppUrl(string $path): string
    {
        $base = rtrim((string) $this->env->get('APP_URL', 'http://localhost:8080'), '/');
        if ($base === '') {
            $base = 'http://localhost:8080';
        }

        $normalizedPath = str_starts_with($path, '/') ? $path : '/' . $path;

        return $base . $normalizedPath;
    }

    public function sendInviteEmail(
        string $recipientEmail,
        string $recipientName,
        string $clubName,
        string $roleLabel,
        string $resetUrl,
        \DateTimeImmutable $expiresAt,
        string $locale = 'en',
    ): bool {
        $tr = $this->translator->withLocale($locale);
        $expiresLabel = $expiresAt->setTimezone(new \DateTimeZone('Europe/Warsaw'))->format('Y-m-d H:i T');

        $subject = $tr->trans('mail.invite.subject');
        $heading = $tr->trans('mail.invite.heading');
        $greeting = $tr->trans('mail.invite.greeting', ['name' => $recipientName]);
        $body = $tr->trans('mail.invite.body', [
            'role' => $roleLabel,
            'club' => $clubName,
        ]);
        $cta = $tr->trans('mail.invite.cta');
        $expires = $tr->trans('mail.invite.expires', ['expires' => $expiresLabel]);
        $fallback = $tr->trans('mail.invite.fallback');
        $footer = $tr->trans('mail.invite.footer');

        $html = $this->renderEmailHtml(
            locale: $tr->getLocale(),
            heading: $heading,
            greeting: $greeting,
            body: $body,
            ctaLabel: $cta,
            ctaUrl: $resetUrl,
            expiresText: $expires,
            fallbackText: $fallback,
            footerText: $footer,
        );
        $plainText = $this->renderEmailPlainText(
            greeting: $greeting,
            body: $body,
            ctaLabel: $cta,
            ctaUrl: $resetUrl,
            expiresText: $expires,
            footerText: $footer,
        );

        return $this->send($recipientEmail, $recipientName, $subject, $html, $plainText);
    }

    public function sendPasswordResetEmail(
        string $recipientEmail,
        string $recipientName,
        string $resetUrl,
        \DateTimeImmutable $expiresAt,
        string $locale = 'en',
    ): bool {
        $tr = $this->translator->withLocale($locale);
        $expiresLabel = $expiresAt->setTimezone(new \DateTimeZone('Europe/Warsaw'))->format('Y-m-d H:i T');

        $subject = $tr->trans('mail.reset.subject');
        $heading = $tr->trans('mail.reset.heading');
        $greeting = $tr->trans('mail.reset.greeting', ['name' => $recipientName]);
        $body = $tr->trans('mail.reset.body');
        $cta = $tr->trans('mail.reset.cta');
        $expires = $tr->trans('mail.reset.expires', ['expires' => $expiresLabel]);
        $fallback = $tr->trans('mail.reset.fallback');
        $footer = $tr->trans('mail.reset.footer');

        $html = $this->renderEmailHtml(
            locale: $tr->getLocale(),
            heading: $heading,
            greeting: $greeting,
            body: $body,
            ctaLabel: $cta,
            ctaUrl: $resetUrl,
            expiresText: $expires,
            fallbackText: $fallback,
            footerText: $footer,
        );
        $plainText = $this->renderEmailPlainText(
            greeting: $greeting,
            body: $body,
            ctaLabel: $cta,
            ctaUrl: $resetUrl,
            expiresText: $expires,
            footerText: $footer,
        );

        return $this->send($recipientEmail, $recipientName, $subject, $html, $plainText);
    }

    private function send(
        string $recipientEmail,
        string $recipientName,
        string $subject,
        string $htmlBody,
        string $plainBody,
    ): bool {
        $host = trim((string) $this->env->get('MAIL_HOST', 'mailpit'));
        $port = $this->env->getInt('MAIL_PORT', 1025);
        $username = trim((string) $this->env->get('MAIL_USERNAME', ''));
        $password = (string) $this->env->get('MAIL_PASSWORD', '');
        $encryption = strtolower(trim((string) $this->env->get('MAIL_ENCRYPTION', '')));
        $fromAddress = trim((string) $this->env->get('MAIL_FROM_ADDRESS', 'no-reply@pandatavolley.com'));
        $fromName = trim((string) $this->env->get('MAIL_FROM_NAME', 'PanData Volley'));

        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->Host = $host !== '' ? $host : 'mailpit';
            $mailer->Port = $port > 0 ? $port : 1025;
            $mailer->CharSet = PHPMailer::CHARSET_UTF8;
            $mailer->Encoding = PHPMailer::ENCODING_BASE64;
            $mailer->Timeout = 10;

            if ($username !== '') {
                $mailer->SMTPAuth = true;
                $mailer->Username = $username;
                $mailer->Password = $password;
            } else {
                $mailer->SMTPAuth = false;
            }

            if ($encryption === 'tls' || $encryption === 'starttls') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'ssl' || $encryption === 'smtps') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mailer->SMTPAutoTLS = false;
                $mailer->SMTPSecure = '';
            }

            $mailer->setFrom(
                $fromAddress !== '' ? $fromAddress : 'no-reply@pandatavolley.com',
                $fromName !== '' ? $fromName : 'PanData Volley'
            );
            $mailer->addAddress($recipientEmail, $recipientName);

            $mailer->isHTML(true);
            $mailer->Subject = $subject;
            $mailer->Body = $htmlBody;
            $mailer->AltBody = $plainBody;

            return $mailer->send();
        } catch (\Throwable $exception) {
            error_log(sprintf(
                'MailerService SMTP failure [%s] host=%s port=%d: %s',
                $exception::class,
                $host,
                $port,
                $exception->getMessage()
            ));

            return false;
        }
    }

    private function renderEmailHtml(
        string $locale,
        string $heading,
        string $greeting,
        string $body,
        string $ctaLabel,
        string $ctaUrl,
        string $expiresText,
        string $fallbackText,
        string $footerText,
    ): string {
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

        return sprintf(
            <<<'HTML'
            <!doctype html>
            <html lang="%s">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>%s</title>
            </head>
            <body style="margin:0;padding:24px;background-color:#F4F5F7;font-family:Inter,Arial,sans-serif;color:#16191D;">
                <table role="presentation" width="100%%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background-color:#FFFFFF;border:1px solid #E2E5EA;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="padding:24px 28px;background-color:#16191D;color:#FFFFFF;">
                            <span style="font-size:18px;font-weight:700;letter-spacing:-0.01em;">PanData</span>
                            <span style="font-size:12px;font-weight:600;letter-spacing:0.12em;color:#F1AC98;margin-left:6px;">VOLLEY</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#16191D;">%s</h1>
                            <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#2D333B;">%s</p>
                            <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#2D333B;">%s</p>
                            <p style="margin:0 0 24px;">
                                <a href="%s" style="display:inline-block;padding:12px 22px;border-radius:8px;background-color:#DE5035;color:#FFFFFF;text-decoration:none;font-weight:600;font-size:14px;">%s</a>
                            </p>
                            <p style="margin:0 0 14px;font-size:13px;line-height:1.5;color:#57606A;">%s</p>
                            <p style="margin:0 0 6px;font-size:12px;line-height:1.5;color:#57606A;">%s</p>
                            <p style="margin:0 0 20px;font-size:12px;line-height:1.5;word-break:break-all;">
                                <a href="%s" style="color:#DE5035;text-decoration:underline;">%s</a>
                            </p>
                            <hr style="border:0;border-top:1px solid #E2E5EA;margin:20px 0;">
                            <p style="margin:0;font-size:12px;line-height:1.5;color:#6E7781;">%s</p>
                        </td>
                    </tr>
                </table>
            </body>
            </html>
            HTML,
            $e($locale),
            $e($heading),
            $e($heading),
            $e($greeting),
            $e($body),
            $e($ctaUrl),
            $e($ctaLabel),
            $e($expiresText),
            $e($fallbackText),
            $e($ctaUrl),
            $e($ctaUrl),
            $e($footerText),
        );
    }

    private function renderEmailPlainText(
        string $greeting,
        string $body,
        string $ctaLabel,
        string $ctaUrl,
        string $expiresText,
        string $footerText,
    ): string {
        return implode("\n\n", [
            'PanData Volley',
            $greeting,
            $body,
            $ctaLabel . ': ' . $ctaUrl,
            $expiresText,
            $footerText,
        ]);
    }
}
