<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\UserRole;
use App\Http\ForbiddenException;
use App\Http\Request;
use App\Model\User;
use App\Security\AccessGuard;
use App\Security\CsrfTokenManager;
use App\Service\RallyAnalysisService;
use App\Service\RallyValidationException;

final class AnalyticsApiController extends AppController
{
    public function __construct(
        private readonly AccessGuard $guard,
        private readonly CsrfTokenManager $csrf,
        private readonly Request $request,
        private readonly RallyAnalysisService $rallyAnalysis,
    ) {
    }

    public function state(int $matchId): void
    {
        $user = $this->requireStaffUser();

        $this->json([
            'ok' => true,
            'state' => $this->rallyAnalysis->getStudioState($matchId, $user),
        ]);
    }

    public function setup(int $matchId): void
    {
        $user = $this->requireStaffUser();
        $this->assertStudioCsrf();

        $payload = $this->request->jsonBody();

        try {
            $result = $this->rallyAnalysis->saveSetup($matchId, $payload, $user, $this->request->clientIp);
            $this->json($result);
        } catch (RallyValidationException $exception) {
            $this->respondValidationError($exception);
        }
    }

    public function recordRally(int $matchId): void
    {
        $user = $this->requireStaffUser();
        $this->assertStudioCsrf();

        $payload = $this->request->jsonBody();

        try {
            $result = $this->rallyAnalysis->recordRally($matchId, $payload, $user, $this->request->clientIp);
            $this->json($result);
        } catch (RallyValidationException $exception) {
            $this->respondValidationError($exception);
        }
    }

    public function deleteEvent(int $matchId, int $eventId): void
    {
        $user = $this->requireStaffUser();
        $this->assertStudioCsrf();

        $scope = (string) ($this->request->queryString('scope', 'rally') ?? 'rally');

        try {
            $result = $this->rallyAnalysis->deleteEventOrRally(
                matchId: $matchId,
                eventId: $eventId,
                actor: $user,
                scope: $scope,
                ipAddress: $this->request->clientIp,
            );
            $this->json($result);
        } catch (RallyValidationException $exception) {
            $this->respondValidationError($exception);
        }
    }

    public function complete(int $matchId): void
    {
        $user = $this->requireStaffUser();
        $this->assertStudioCsrf();

        try {
            $result = $this->rallyAnalysis->completeAnalysis($matchId, $user, $this->request->clientIp);
            $this->json($result);
        } catch (RallyValidationException $exception) {
            $this->respondValidationError($exception);
        }
    }

    public function discard(int $matchId): void
    {
        $user = $this->requireStaffUser();
        $this->assertStudioCsrf();

        try {
            $result = $this->rallyAnalysis->discardAnalysis($matchId, $user, $this->request->clientIp);
            $this->json($result);
        } catch (RallyValidationException $exception) {
            $this->respondValidationError($exception);
        }
    }

    public function events(int $matchId): void
    {
        $user = $this->guard->requireAuthenticated(false);
        if (!$user->role->isClubScoped() || $user->clubId === null) {
            throw new ForbiddenException('Club context is required to access match events.');
        }

        $playerUserId = $this->request->queryInt('player_id', null, 1);
        $skill = $this->request->queryString('skill', null);
        $setNumber = $this->request->queryInt('set', null, 1, 5);

        $result = $this->rallyAnalysis->getEvents(
            matchId: $matchId,
            actor: $user,
            playerUserId: $playerUserId,
            skill: $skill,
            setNumber: $setNumber,
        );

        $this->json($result);
    }

    private function requireStaffUser(): User
    {
        $user = $this->guard->requireAuthenticated(false);
        if (
            $user->clubId === null
            || !in_array($user->role, [UserRole::ClubAdmin, UserRole::Coach, UserRole::Analyst], true)
        ) {
            throw new ForbiddenException('Only club staff can perform match analysis.');
        }

        return $user;
    }

    private function assertStudioCsrf(): void
    {
        $token = $this->request->header('x-csrf-token') ?? $this->request->postString('_csrf_token');
        $this->csrf->assertValid($token, 'analysis_studio');
    }

    private function respondValidationError(RallyValidationException $exception): void
    {
        $this->json([
            'error' => [
                'status' => 422,
                'code' => 'VALIDATION_ERROR',
                'message' => $this->transMsg($exception->getMessage()),
                'errors' => array_map(fn (string $m): string => $this->transMsg($m), $exception->errors),
            ],
        ], 422);
    }
}
