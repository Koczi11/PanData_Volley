<?php

declare(strict_types=1);

namespace App\Config;

use App\Container;
use App\Controller\AdminController;
use App\Controller\AnalystController;
use App\Controller\AnalyticsApiController;
use App\Controller\AppController;
use App\Controller\BaseClubController;
use App\Controller\CoachController;
use App\Controller\LocaleController;
use App\Controller\MatchApiController;
use App\Controller\PlatformController;
use App\Controller\PlayerController;
use App\Controller\SecurityController;
use App\Http\ErrorResponder;
use App\Http\Request;
use App\I18n\Translator;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\ClubRepositoryInterface;
use App\Repository\MatchAnalysisRepositoryInterface;
use App\Repository\MatchRepositoryInterface;
use App\Repository\MatchVideoRepositoryInterface;
use App\Repository\PdoAuditLogRepository;
use App\Repository\PdoClubRepository;
use App\Repository\PdoMatchAnalysisRepository;
use App\Repository\PdoMatchRepository;
use App\Repository\PdoMatchVideoRepository;
use App\Repository\PdoPlayerDirectoryRepository;
use App\Repository\PdoPlayerProfileRepository;
use App\Repository\PdoScheduleRepository;
use App\Repository\PdoTokenRepository;
use App\Repository\PdoUserRepository;
use App\Repository\PlayerDirectoryRepositoryInterface;
use App\Repository\PlayerProfileRepositoryInterface;
use App\Repository\ScheduleRepositoryInterface;
use App\Repository\TokenRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Routing;
use App\Security\AccessGuard;
use App\Security\AuthService;
use App\Security\CsrfTokenManager;
use App\Security\SessionInterface;
use App\Security\SessionManager;
use App\Service\AccountProfileService;
use App\Service\ClubDashboardService;
use App\Service\ClubManagementService;
use App\Service\CronCleanupService;
use App\Service\FileUploadService;
use App\Service\MailerInterface;
use App\Service\MailerService;
use App\Service\MatchManagementService;
use App\Service\MatchVideoService;
use App\Service\PasswordResetService;
use App\Service\PdfReportService;
use App\Service\PlatformManagementService;
use App\Service\RallyAnalysisService;
use App\Service\ScheduleService;
use App\Service\YouTubeService;

final class ContainerFactory
{
    public static function create(string $rootPath, ?Request $request = null): Container
    {
        $container = new Container();
        $normalizedRoot = rtrim($rootPath, '/\\');

        $container->singleton(Env::class, static fn (): Env => Env::load($normalizedRoot . '/.env'));

        $container->singleton(Database::class, static fn (Container $c): Database => new Database($c->get(Env::class)));

        $container->singleton(\PDO::class, static fn (Container $c): \PDO => $c->get(Database::class)->getConnection());

        $container->singleton(Request::class, static fn (): Request => $request ?? Request::fromGlobals());

        $container->singleton(
            SessionManager::class,
            static function (Container $c): SessionManager {
                /** @var Request $req */
                $req = $c->get(Request::class);

                return new SessionManager(isSecure: $req->isHttps);
            }
        );

        $container->singleton(
            SessionInterface::class,
            static fn (Container $c): SessionInterface => $c->get(SessionManager::class)
        );

        $container->singleton(
            CsrfTokenManager::class,
            static fn (Container $c): CsrfTokenManager => new CsrfTokenManager($c->get(SessionInterface::class))
        );

        $container->singleton(
            Translator::class,
            static function (Container $c) use ($normalizedRoot): Translator {
                $translationsDir = $normalizedRoot . '/translations';
                if (PHP_SAPI === 'cli') {
                    return new Translator($translationsDir, Translator::DEFAULT_LOCALE);
                }

                /** @var SessionInterface $session */
                $session = $c->get(SessionInterface::class);
                /** @var Request $req */
                $req = $c->get(Request::class);

                $sessionRaw = $session->get(Translator::SESSION_KEY);
                $sessionLocale = is_string($sessionRaw) ? $sessionRaw : null;
                $cookieLocale = $req->cookie(Translator::COOKIE_NAME);
                $userLocale = null;

                // Never resolve AuthService here (would create circular DI with Translator).
                if (
                    Translator::normalizeLocale($sessionLocale) === null
                    && Translator::normalizeLocale($cookieLocale) === null
                ) {
                    $sessionUserId = $session->get('auth_user_id');
                    if (is_int($sessionUserId) && $sessionUserId > 0) {
                        try {
                            /** @var UserRepositoryInterface $userRepo */
                            $userRepo = $c->get(UserRepositoryInterface::class);
                            $userLocale = $userRepo->findById($sessionUserId)?->preferredLocale;
                        } catch (\Throwable) {
                            $userLocale = null;
                        }
                    }
                }

                $resolved = Translator::resolveLocale(
                    sessionLocale: $sessionLocale,
                    cookieLocale: $cookieLocale,
                    userLocale: $userLocale,
                    acceptLanguage: $req->header('accept-language'),
                );

                return new Translator($translationsDir, $resolved);
            }
        );

        $container->singleton(
            ErrorResponder::class,
            static fn (Container $c): ErrorResponder => new ErrorResponder(
                viewsPath: $normalizedRoot . '/public/views',
                translator: $c->get(Translator::class),
                csrf: $c->get(CsrfTokenManager::class),
            )
        );

        $container->singleton(
            UserRepositoryInterface::class,
            static fn (Container $c): UserRepositoryInterface => new PdoUserRepository($c->get(\PDO::class))
        );

        $container->singleton(
            TokenRepositoryInterface::class,
            static fn (Container $c): TokenRepositoryInterface => new PdoTokenRepository($c->get(\PDO::class))
        );

        $container->singleton(
            AuditLogRepositoryInterface::class,
            static fn (Container $c): AuditLogRepositoryInterface => new PdoAuditLogRepository($c->get(\PDO::class))
        );

        $container->singleton(
            ClubRepositoryInterface::class,
            static fn (Container $c): ClubRepositoryInterface => new PdoClubRepository($c->get(\PDO::class))
        );

        $container->singleton(
            MatchRepositoryInterface::class,
            static fn (Container $c): MatchRepositoryInterface => new PdoMatchRepository($c->get(\PDO::class))
        );

        $container->singleton(
            MatchVideoRepositoryInterface::class,
            static fn (Container $c): MatchVideoRepositoryInterface => new PdoMatchVideoRepository($c->get(\PDO::class))
        );

        $container->singleton(
            MatchAnalysisRepositoryInterface::class,
            static fn (Container $c): MatchAnalysisRepositoryInterface => new PdoMatchAnalysisRepository($c->get(\PDO::class))
        );

        $container->singleton(
            ScheduleRepositoryInterface::class,
            static fn (Container $c): ScheduleRepositoryInterface => new PdoScheduleRepository($c->get(\PDO::class))
        );

        $container->singleton(
            PlayerProfileRepositoryInterface::class,
            static fn (Container $c): PlayerProfileRepositoryInterface => new PdoPlayerProfileRepository($c->get(\PDO::class))
        );

        $container->singleton(
            PlayerDirectoryRepositoryInterface::class,
            static fn (Container $c): PlayerDirectoryRepositoryInterface => new PdoPlayerDirectoryRepository($c->get(\PDO::class))
        );

        $container->singleton(
            MailerInterface::class,
            static fn (Container $c): MailerInterface => new MailerService(
                env: $c->get(Env::class),
                translator: $c->get(Translator::class),
            )
        );

        $container->singleton(
            PasswordResetService::class,
            static fn (Container $c): PasswordResetService => new PasswordResetService(
                pdo: $c->get(\PDO::class),
                users: $c->get(UserRepositoryInterface::class),
                tokens: $c->get(TokenRepositoryInterface::class),
                auditLogs: $c->get(AuditLogRepositoryInterface::class),
                mailer: $c->get(MailerInterface::class),
                translator: $c->get(Translator::class),
            )
        );

        $container->singleton(
            CronCleanupService::class,
            static function (Container $c) use ($normalizedRoot): CronCleanupService {
                /** @var Env $env */
                $env = $c->get(Env::class);
                $retentionDays = max(1, $env->getInt('CRON_AUDIT_RETENTION_DAYS', CronCleanupService::DEFAULT_AUDIT_RETENTION_DAYS));

                return new CronCleanupService(
                    tokens: $c->get(TokenRepositoryInterface::class),
                    auditLogs: $c->get(AuditLogRepositoryInterface::class),
                    logFilePath: $normalizedRoot . '/storage/logs/cron.log',
                    defaultAuditRetentionDays: $retentionDays,
                );
            }
        );

        $container->singleton(
            ScheduleService::class,
            static fn (Container $c): ScheduleService => new ScheduleService(
                pdo: $c->get(\PDO::class),
                scheduleEvents: $c->get(ScheduleRepositoryInterface::class),
                matches: $c->get(MatchRepositoryInterface::class),
                auditLogs: $c->get(AuditLogRepositoryInterface::class),
                translator: $c->get(Translator::class),
            )
        );

        $container->singleton(
            ClubDashboardService::class,
            static fn (Container $c): ClubDashboardService => new ClubDashboardService(
                clubs: $c->get(ClubRepositoryInterface::class),
                users: $c->get(UserRepositoryInterface::class),
                matches: $c->get(MatchRepositoryInterface::class),
                scheduleEvents: $c->get(ScheduleRepositoryInterface::class),
                matchAnalysis: $c->get(MatchAnalysisRepositoryInterface::class),
                scheduleService: $c->get(ScheduleService::class),
                translator: $c->get(Translator::class),
            )
        );

        $container->singleton(
            YouTubeService::class,
            static fn (): YouTubeService => new YouTubeService()
        );

        $container->singleton(
            FileUploadService::class,
            static fn (): FileUploadService => new FileUploadService($normalizedRoot . '/public')
        );

        $container->singleton(
            ClubManagementService::class,
            static fn (Container $c): ClubManagementService => new ClubManagementService(
                pdo: $c->get(\PDO::class),
                clubs: $c->get(ClubRepositoryInterface::class),
                users: $c->get(UserRepositoryInterface::class),
                playerProfiles: $c->get(PlayerProfileRepositoryInterface::class),
                tokens: $c->get(TokenRepositoryInterface::class),
                auditLogs: $c->get(AuditLogRepositoryInterface::class),
                fileUpload: $c->get(FileUploadService::class),
                mailer: $c->get(MailerInterface::class),
                translator: $c->get(Translator::class),
            )
        );

        $container->singleton(
            AccountProfileService::class,
            static fn (Container $c): AccountProfileService => new AccountProfileService(
                pdo: $c->get(\PDO::class),
                users: $c->get(UserRepositoryInterface::class),
                tokens: $c->get(TokenRepositoryInterface::class),
                auditLogs: $c->get(AuditLogRepositoryInterface::class),
                fileUpload: $c->get(FileUploadService::class),
            )
        );

        $container->singleton(
            RallyAnalysisService::class,
            static fn (Container $c): RallyAnalysisService => new RallyAnalysisService(
                pdo: $c->get(\PDO::class),
                matches: $c->get(MatchRepositoryInterface::class),
                videos: $c->get(MatchVideoRepositoryInterface::class),
                analysis: $c->get(MatchAnalysisRepositoryInterface::class),
                auditLogs: $c->get(AuditLogRepositoryInterface::class),
            )
        );

        $container->singleton(
            PdfReportService::class,
            static fn (Container $c): PdfReportService => new PdfReportService(
                viewsBasePath: $normalizedRoot . '/public/views',
                translator: $c->get(Translator::class),
            )
        );

        $container->singleton(
            MatchVideoService::class,
            static fn (Container $c): MatchVideoService => new MatchVideoService(
                pdo: $c->get(\PDO::class),
                matches: $c->get(MatchRepositoryInterface::class),
                videos: $c->get(MatchVideoRepositoryInterface::class),
                auditLogs: $c->get(AuditLogRepositoryInterface::class),
                youtube: $c->get(YouTubeService::class),
            )
        );

        $container->singleton(
            MatchManagementService::class,
            static fn (Container $c): MatchManagementService => new MatchManagementService(
                pdo: $c->get(\PDO::class),
                matches: $c->get(MatchRepositoryInterface::class),
                videos: $c->get(MatchVideoRepositoryInterface::class),
                auditLogs: $c->get(AuditLogRepositoryInterface::class),
                youtube: $c->get(YouTubeService::class),
            )
        );

        $container->singleton(
            PlatformManagementService::class,
            static fn (Container $c): PlatformManagementService => new PlatformManagementService(
                pdo: $c->get(\PDO::class),
                clubs: $c->get(ClubRepositoryInterface::class),
                users: $c->get(UserRepositoryInterface::class),
                tokens: $c->get(TokenRepositoryInterface::class),
                auditLogs: $c->get(AuditLogRepositoryInterface::class),
                mailer: $c->get(MailerInterface::class),
                translator: $c->get(Translator::class),
            )
        );

        $container->singleton(
            AuthService::class,
            static fn (Container $c): AuthService => new AuthService(
                users: $c->get(UserRepositoryInterface::class),
                tokens: $c->get(TokenRepositoryInterface::class),
                auditLogs: $c->get(AuditLogRepositoryInterface::class),
                session: $c->get(SessionInterface::class),
                csrf: $c->get(CsrfTokenManager::class),
                translator: $c->get(Translator::class),
            )
        );

        $container->singleton(
            AccessGuard::class,
            static fn (Container $c): AccessGuard => new AccessGuard(
                auth: $c->get(AuthService::class),
                session: $c->get(SessionInterface::class),
                request: $c->get(Request::class),
            )
        );

        $container->bind(
            LocaleController::class,
            static fn (Container $c): LocaleController => new LocaleController(
                request: $c->get(Request::class),
                session: $c->get(SessionInterface::class),
                csrf: $c->get(CsrfTokenManager::class),
                translator: $c->get(Translator::class),
                auth: $c->get(AuthService::class),
                users: $c->get(UserRepositoryInterface::class),
            )
        );

        $container->bind(
            SecurityController::class,
            static fn (Container $c): SecurityController => new SecurityController(
                auth: $c->get(AuthService::class),
                csrf: $c->get(CsrfTokenManager::class),
                session: $c->get(SessionInterface::class),
                guard: $c->get(AccessGuard::class),
                request: $c->get(Request::class),
                passwordReset: $c->get(PasswordResetService::class),
            )
        );

        $container->bind(
            PlatformController::class,
            static fn (Container $c): PlatformController => new PlatformController(
                guard: $c->get(AccessGuard::class),
                csrf: $c->get(CsrfTokenManager::class),
                session: $c->get(SessionManager::class),
                request: $c->get(Request::class),
                accountProfileService: $c->get(AccountProfileService::class),
                clubs: $c->get(ClubRepositoryInterface::class),
                users: $c->get(UserRepositoryInterface::class),
                auditLogs: $c->get(AuditLogRepositoryInterface::class),
                platformService: $c->get(PlatformManagementService::class),
            )
        );

        $container->bind(
            MatchApiController::class,
            static fn (Container $c): MatchApiController => new MatchApiController(
                guard: $c->get(AccessGuard::class),
                request: $c->get(Request::class),
                matches: $c->get(MatchRepositoryInterface::class),
                matchVideos: $c->get(MatchVideoRepositoryInterface::class),
            )
        );

        $container->bind(
            AnalyticsApiController::class,
            static fn (Container $c): AnalyticsApiController => new AnalyticsApiController(
                guard: $c->get(AccessGuard::class),
                csrf: $c->get(CsrfTokenManager::class),
                request: $c->get(Request::class),
                rallyAnalysis: $c->get(RallyAnalysisService::class),
            )
        );

        $container->bind(
            AdminController::class,
            static fn (Container $c): AdminController => new AdminController(
                guard: $c->get(AccessGuard::class),
                csrf: $c->get(CsrfTokenManager::class),
                session: $c->get(SessionManager::class),
                request: $c->get(Request::class),
                accountProfileService: $c->get(AccountProfileService::class),
                matches: $c->get(MatchRepositoryInterface::class),
                matchVideos: $c->get(MatchVideoRepositoryInterface::class),
                matchVideoService: $c->get(MatchVideoService::class),
                youtubeService: $c->get(YouTubeService::class),
                rallyAnalysisService: $c->get(RallyAnalysisService::class),
                pdfReportService: $c->get(PdfReportService::class),
                matchManagementService: $c->get(MatchManagementService::class),
                scheduleService: $c->get(ScheduleService::class),
                clubDashboardService: $c->get(ClubDashboardService::class),
                playerDirectory: $c->get(PlayerDirectoryRepositoryInterface::class),
                clubManagementService: $c->get(ClubManagementService::class),
            )
        );

        foreach ([
            CoachController::class,
            AnalystController::class,
            PlayerController::class,
        ] as $clubControllerClass) {
            $container->bind(
                $clubControllerClass,
                static fn (Container $c): BaseClubController => new $clubControllerClass(
                    guard: $c->get(AccessGuard::class),
                    csrf: $c->get(CsrfTokenManager::class),
                    session: $c->get(SessionManager::class),
                    request: $c->get(Request::class),
                    accountProfileService: $c->get(AccountProfileService::class),
                    matches: $c->get(MatchRepositoryInterface::class),
                    matchVideos: $c->get(MatchVideoRepositoryInterface::class),
                    matchVideoService: $c->get(MatchVideoService::class),
                    youtubeService: $c->get(YouTubeService::class),
                    rallyAnalysisService: $c->get(RallyAnalysisService::class),
                    pdfReportService: $c->get(PdfReportService::class),
                    matchManagementService: $c->get(MatchManagementService::class),
                    scheduleService: $c->get(ScheduleService::class),
                    clubDashboardService: $c->get(ClubDashboardService::class),
                    playerDirectory: $c->get(PlayerDirectoryRepositoryInterface::class),
                )
            );
        }

        $container->singleton(
            Routing::class,
            static fn (Container $c): Routing => new Routing(
                controllerFactory: static function (string $controllerClass) use ($c): AppController {
                    /** @var AppController $controller */
                    $controller = $c->get($controllerClass);
                    $controller->setViewContext(
                        translator: $c->get(Translator::class),
                        csrf: $c->get(CsrfTokenManager::class),
                        request: $c->get(Request::class),
                    );

                    return $controller;
                },
                errorResponder: $c->get(ErrorResponder::class),
            )
        );

        return $container;
    }
}
