<?php

declare(strict_types=1);

use App\Config\ContainerFactory;
use App\Controller\AdminController;
use App\Controller\AnalystController;
use App\Controller\AnalyticsApiController;
use App\Controller\CoachController;
use App\Controller\LocaleController;
use App\Controller\MatchApiController;
use App\Controller\PlatformController;
use App\Controller\PlayerController;
use App\Controller\SecurityController;
use App\Http\ErrorResponder;
use App\Http\Request;
use App\Routing;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$request = Request::fromGlobals();
$container = ContainerFactory::create(dirname(__DIR__), $request);

/** @var Routing $routing */
$routing = $container->get(Routing::class);

$routing->get('/', SecurityController::class, 'login');
$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'authenticate');
$routing->post('/logout', SecurityController::class, 'logout');
$routing->post('/locale', LocaleController::class, 'switchLocale');
$routing->get('/forgot-password', SecurityController::class, 'forgotPassword');
$routing->post('/forgot-password', SecurityController::class, 'sendPasswordReset');
$routing->get('/reset-password', SecurityController::class, 'resetPassword');
$routing->post('/reset-password', SecurityController::class, 'processPasswordReset');
$routing->get('/privacy', SecurityController::class, 'privacy');
$routing->get('/api/auth/me', SecurityController::class, 'me');

$routing->get('/platform', PlatformController::class, 'index');
$routing->get('/platform/profile', PlatformController::class, 'profile');
$routing->post('/platform/profile', PlatformController::class, 'updateProfile');
$routing->post('/platform/profile/password', PlatformController::class, 'updatePassword');
$routing->get('/platform/clubs', PlatformController::class, 'clubs');
$routing->post('/platform/clubs', PlatformController::class, 'createClub');
$routing->get('/platform/clubs/{id}', PlatformController::class, 'clubShow');
$routing->get('/platform/clubs/slug/{slug:[a-z0-9-]+}', PlatformController::class, 'clubBySlug');
$routing->post('/platform/clubs/{id}', PlatformController::class, 'updateClub');
$routing->get('/platform/admins', PlatformController::class, 'admins');
$routing->post('/platform/admins', PlatformController::class, 'createClubAdmin');
$routing->get('/platform/users', PlatformController::class, 'users');
$routing->get('/platform/audit', PlatformController::class, 'audit');
$routing->post('/api/platform/clubs/{id}/toggle', PlatformController::class, 'toggleClubApi');
$routing->post('/api/platform/users/{id}/toggle', PlatformController::class, 'toggleUserApi');

$routing->get('/api/matches', MatchApiController::class, 'index');

$routing->get('/api/analytics/{matchId}/state', AnalyticsApiController::class, 'state');
$routing->post('/api/analytics/{matchId}/setup', AnalyticsApiController::class, 'setup');
$routing->post('/api/analytics/{matchId}/rallies', AnalyticsApiController::class, 'recordRally');
$routing->delete('/api/analytics/{matchId}/events/{eventId}', AnalyticsApiController::class, 'deleteEvent');
$routing->post('/api/analytics/{matchId}/complete', AnalyticsApiController::class, 'complete');
$routing->post('/api/analytics/{matchId}/discard', AnalyticsApiController::class, 'discard');
$routing->get('/api/analytics/{matchId}/events', AnalyticsApiController::class, 'events');

$routing->get('/admin', AdminController::class, 'index');
$routing->get('/admin/profile', AdminController::class, 'profile');
$routing->post('/admin/profile', AdminController::class, 'updateProfile');
$routing->post('/admin/profile/password', AdminController::class, 'updatePassword');
$routing->get('/admin/club', AdminController::class, 'club');
$routing->post('/admin/club', AdminController::class, 'updateClub');
$routing->get('/admin/matches', AdminController::class, 'matches');
$routing->post('/admin/matches', AdminController::class, 'createMatch');
$routing->get('/admin/matches/{id}', AdminController::class, 'matchShow');
$routing->post('/admin/matches/{id}/edit', AdminController::class, 'editMatch');
$routing->post('/admin/matches/{id}/delete', AdminController::class, 'deleteMatch');
$routing->post('/admin/matches/{id}/videos', AdminController::class, 'addMatchVideo');
$routing->post('/admin/matches/{id}/videos/{videoId}/delete', AdminController::class, 'deleteMatchVideo');
$routing->get('/admin/analytics', AdminController::class, 'analytics');
$routing->get('/admin/analytics/{id}/studio', AdminController::class, 'analyticsStudio');
$routing->get('/admin/analytics/{id}/report', AdminController::class, 'analyticsReport');
$routing->get('/admin/analytics/{id}/report/pdf', AdminController::class, 'analyticsReportPdf');
$routing->get('/admin/accounts', AdminController::class, 'accounts');
$routing->post('/admin/accounts', AdminController::class, 'createAccount');
$routing->post('/admin/accounts/{id}', AdminController::class, 'updateAccount');
$routing->post('/admin/accounts/{id}/toggle', AdminController::class, 'toggleAccountActive');

$routing->get('/coach', CoachController::class, 'index');
$routing->get('/coach/profile', CoachController::class, 'profile');
$routing->post('/coach/profile', CoachController::class, 'updateProfile');
$routing->post('/coach/profile/password', CoachController::class, 'updatePassword');
$routing->get('/coach/schedule', CoachController::class, 'schedule');
$routing->post('/coach/schedule', CoachController::class, 'createScheduleEvent');
$routing->post('/coach/schedule/{id}', CoachController::class, 'updateScheduleEvent');
$routing->post('/coach/schedule/{id}/delete', CoachController::class, 'deleteScheduleEvent');
$routing->get('/coach/matches', CoachController::class, 'matches');
$routing->post('/coach/matches', CoachController::class, 'createMatch');
$routing->get('/coach/matches/{id}', CoachController::class, 'matchShow');
$routing->post('/coach/matches/{id}/edit', CoachController::class, 'editMatch');
$routing->post('/coach/matches/{id}/delete', CoachController::class, 'deleteMatch');
$routing->post('/coach/matches/{id}/videos', CoachController::class, 'addMatchVideo');
$routing->post('/coach/matches/{id}/videos/{videoId}/delete', CoachController::class, 'deleteMatchVideo');
$routing->get('/coach/analytics', CoachController::class, 'analytics');
$routing->get('/coach/analytics/{id}/studio', CoachController::class, 'analyticsStudio');
$routing->get('/coach/analytics/{id}/report', CoachController::class, 'analyticsReport');
$routing->get('/coach/analytics/{id}/report/pdf', CoachController::class, 'analyticsReportPdf');
$routing->get('/coach/players', CoachController::class, 'players');

$routing->get('/analyst', AnalystController::class, 'index');
$routing->get('/analyst/profile', AnalystController::class, 'profile');
$routing->post('/analyst/profile', AnalystController::class, 'updateProfile');
$routing->post('/analyst/profile/password', AnalystController::class, 'updatePassword');
$routing->get('/analyst/schedule', AnalystController::class, 'schedule');
$routing->post('/analyst/schedule', AnalystController::class, 'createScheduleEvent');
$routing->post('/analyst/schedule/{id}', AnalystController::class, 'updateScheduleEvent');
$routing->post('/analyst/schedule/{id}/delete', AnalystController::class, 'deleteScheduleEvent');
$routing->get('/analyst/matches', AnalystController::class, 'matches');
$routing->post('/analyst/matches', AnalystController::class, 'createMatch');
$routing->get('/analyst/matches/{id}', AnalystController::class, 'matchShow');
$routing->post('/analyst/matches/{id}/edit', AnalystController::class, 'editMatch');
$routing->post('/analyst/matches/{id}/delete', AnalystController::class, 'deleteMatch');
$routing->post('/analyst/matches/{id}/videos', AnalystController::class, 'addMatchVideo');
$routing->post('/analyst/matches/{id}/videos/{videoId}/delete', AnalystController::class, 'deleteMatchVideo');
$routing->get('/analyst/analytics', AnalystController::class, 'analytics');
$routing->get('/analyst/analytics/{id}/studio', AnalystController::class, 'analyticsStudio');
$routing->get('/analyst/analytics/{id}/report', AnalystController::class, 'analyticsReport');
$routing->get('/analyst/analytics/{id}/report/pdf', AnalystController::class, 'analyticsReportPdf');
$routing->get('/analyst/players', AnalystController::class, 'players');

$routing->get('/player', PlayerController::class, 'index');
$routing->get('/player/profile', PlayerController::class, 'profile');
$routing->post('/player/profile', PlayerController::class, 'updateProfile');
$routing->post('/player/profile/password', PlayerController::class, 'updatePassword');
$routing->get('/player/schedule', PlayerController::class, 'schedule');
$routing->post('/player/schedule', PlayerController::class, 'createScheduleEvent');
$routing->post('/player/schedule/{id}', PlayerController::class, 'updateScheduleEvent');
$routing->post('/player/schedule/{id}/delete', PlayerController::class, 'deleteScheduleEvent');
$routing->get('/player/matches', PlayerController::class, 'matches');
$routing->post('/player/matches', PlayerController::class, 'createMatch');
$routing->get('/player/matches/{id}', PlayerController::class, 'matchShow');
$routing->post('/player/matches/{id}/edit', PlayerController::class, 'editMatch');
$routing->post('/player/matches/{id}/delete', PlayerController::class, 'deleteMatch');
$routing->post('/player/matches/{id}/videos', PlayerController::class, 'addMatchVideo');
$routing->post('/player/matches/{id}/videos/{videoId}/delete', PlayerController::class, 'deleteMatchVideo');
$routing->get('/player/analytics', PlayerController::class, 'analytics');
$routing->get('/player/analytics/{id}/studio', PlayerController::class, 'analyticsStudio');
$routing->get('/player/analytics/{id}/report', PlayerController::class, 'analyticsReport');
$routing->get('/player/analytics/{id}/report/pdf', PlayerController::class, 'analyticsReportPdf');

try {
    $routing->dispatch($request);
} catch (\Throwable $exception) {
    /** @var ErrorResponder $errorResponder */
    $errorResponder = $container->get(ErrorResponder::class);
    $errorResponder->respondServerError($request, $exception);
}
