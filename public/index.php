<?php

declare(strict_types=1);

use App\Config\ContainerFactory;
use App\Controller\AdminController;
use App\Controller\AnalystController;
use App\Controller\CoachController;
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
$routing->get('/api/auth/me', SecurityController::class, 'me');

$routing->get('/platform', PlatformController::class, 'index');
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

$routing->get('/admin', AdminController::class, 'index');
$routing->get('/admin/club', AdminController::class, 'club');
$routing->get('/admin/matches', AdminController::class, 'matches');
$routing->get('/admin/analytics', AdminController::class, 'analytics');
$routing->get('/admin/accounts', AdminController::class, 'accounts');

$routing->get('/coach', CoachController::class, 'index');
$routing->get('/coach/schedule', CoachController::class, 'schedule');
$routing->get('/coach/matches', CoachController::class, 'matches');
$routing->get('/coach/analytics', CoachController::class, 'analytics');
$routing->get('/coach/players', CoachController::class, 'players');

$routing->get('/analyst', AnalystController::class, 'index');
$routing->get('/analyst/schedule', AnalystController::class, 'schedule');
$routing->get('/analyst/matches', AnalystController::class, 'matches');
$routing->get('/analyst/analytics', AnalystController::class, 'analytics');
$routing->get('/analyst/players', AnalystController::class, 'players');

$routing->get('/player', PlayerController::class, 'index');
$routing->get('/player/schedule', PlayerController::class, 'schedule');
$routing->get('/player/matches', PlayerController::class, 'matches');
$routing->get('/player/analytics', PlayerController::class, 'analytics');

try {
    $routing->dispatch($request);
} catch (\Throwable $exception) {
    /** @var ErrorResponder $errorResponder */
    $errorResponder = $container->get(ErrorResponder::class);
    $errorResponder->respondServerError($request, $exception);
}
