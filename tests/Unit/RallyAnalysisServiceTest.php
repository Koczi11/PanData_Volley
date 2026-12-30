<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enum\UserRole;
use App\Http\ForbiddenException;
use App\Model\MatchEvent;
use App\Model\MatchSet;
use App\Repository\AuditLogRepositoryInterface;
use App\Repository\MatchAnalysisRepositoryInterface;
use App\Repository\MatchRepositoryInterface;
use App\Repository\MatchVideoRepositoryInterface;
use App\Service\RallyAnalysisService;
use App\Service\RallyValidationException;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Support\FakePdo;
use Tests\Unit\Support\TestFixtures;

final class RallyAnalysisServiceTest extends TestCase
{
    public function testPlayerCannotConfigureSetupOrRecordRally(): void
    {
        $player = TestFixtures::user(id: 50, role: UserRole::Player, clubId: 1);
        $service = new RallyAnalysisService(
            new FakePdo(),
            $this->createStub(MatchRepositoryInterface::class),
            $this->createStub(MatchVideoRepositoryInterface::class),
            $this->createStub(MatchAnalysisRepositoryInterface::class),
            $this->createStub(AuditLogRepositoryInterface::class),
        );

        try {
            $service->saveSetup(1, [], $player);
            self::fail('Expected ForbiddenException for player setup.');
        } catch (ForbiddenException) {
            self::assertTrue(true);
        }

        $this->expectException(ForbiddenException::class);
        $service->recordRally(1, [], $player);
    }

    public function testSaveSetupValidatesDistinctStartersAndSetterInLineup(): void
    {
        $analyst = TestFixtures::user(id: 3, role: UserRole::Analyst, clubId: 1);
        $match = TestFixtures::matchEntity(id: 1, clubId: 1);
        $roster = [
            TestFixtures::clubPlayer(11, 'setter'),
            TestFixtures::clubPlayer(12, 'outside_hitter'),
            TestFixtures::clubPlayer(13, 'middle_blocker'),
            TestFixtures::clubPlayer(14, 'opposite'),
            TestFixtures::clubPlayer(15, 'outside_hitter'),
            TestFixtures::clubPlayer(16, 'middle_blocker'),
            TestFixtures::clubPlayer(17, 'libero'),
        ];

        $matches = $this->createStub(MatchRepositoryInterface::class);
        $matches->method('findByIdForClub')->willReturnMap([[1, 1, $match]]);
        $matches->method('findSetsByMatchId')->willReturn([]);

        $videos = $this->createStub(MatchVideoRepositoryInterface::class);
        $videos->method('findByMatchId')->willReturn([]);

        $analysis = $this->createMock(MatchAnalysisRepositoryInterface::class);
        $analysis->method('findClubPlayersWithProfiles')->willReturn($roster);
        $analysis->method('findSessionByMatchId')->willReturn(null);
        $analysis->method('findSetByNumber')->willReturn(null);
        $analysis->method('findEventsByMatchId')->willReturn([]);
        $analysis->method('findPlayerMatchStats')->willReturn([]);
        $analysis->method('getNextRallyNumber')->willReturn(1);
        $analysis->expects(self::once())->method('upsertSession')->willReturn(TestFixtures::analysisSession(matchId: 1));
        $analysis->method('upsertSetScore')->willReturn(new MatchSet(1, 1, 1, 0, 0, null));

        $pdo = new FakePdo();
        $service = new RallyAnalysisService(
            $pdo,
            $matches,
            $videos,
            $analysis,
            $this->createStub(AuditLogRepositoryInterface::class),
        );

        $result = $service->saveSetup(1, [
            'starting_server' => 'opponent',
            'current_set' => 1,
            'current_rotation' => 6,
            'p1' => 11,
            'p2' => 12,
            'p3' => 13,
            'p4' => 14,
            'p5' => 15,
            'p6' => 16,
            'setter_user_id' => 11,
            'libero_user_id' => 17,
        ], $analyst);

        self::assertTrue($result['ok']);
        self::assertSame(1, $pdo->commitCount);

        $this->expectException(RallyValidationException::class);
        $service->saveSetup(1, [
            'starting_server' => 'club',
            'current_set' => 1,
            'current_rotation' => 1,
            'p1' => 11,
            'p2' => 11,
            'p3' => 13,
            'p4' => 14,
            'p5' => 15,
            'p6' => 16,
            'setter_user_id' => 17,
            'libero_user_id' => 16,
        ], $analyst);
    }

    public function testRecordRallyAdvancesRotationOnSideOutFromOpponent(): void
    {
        $analyst = TestFixtures::user(id: 3, role: UserRole::Analyst, clubId: 1);
        $match = TestFixtures::matchEntity(id: 1, clubId: 1);
        $session = TestFixtures::analysisSession(
            matchId: 1,
            currentSet: 1,
            currentRotation: 6,
            currentServer: 'opponent',
            startingServer: 'opponent',
        );
        $roster = [
            TestFixtures::clubPlayer(11, 'setter'),
            TestFixtures::clubPlayer(12, 'outside_hitter'),
            TestFixtures::clubPlayer(13, 'middle_blocker'),
            TestFixtures::clubPlayer(14, 'opposite'),
            TestFixtures::clubPlayer(15, 'outside_hitter'),
            TestFixtures::clubPlayer(16, 'middle_blocker'),
            TestFixtures::clubPlayer(17, 'libero'),
        ];

        $matches = $this->createStub(MatchRepositoryInterface::class);
        $matches->method('findByIdForClub')->willReturnMap([[1, 1, $match]]);
        $matches->method('findSetsByMatchId')->willReturn([]);

        $videos = $this->createStub(MatchVideoRepositoryInterface::class);
        $videos->method('findByMatchId')->willReturn([]);

        $capturedSession = null;
        $analysis = $this->createMock(MatchAnalysisRepositoryInterface::class);
        $analysis->method('findClubPlayersWithProfiles')->willReturn($roster);
        $analysis->method('findSessionByMatchId')->willReturn($session);
        $analysis->method('findSetByNumber')->willReturn(null);
        $analysis->method('getNextRallyNumber')->willReturn(1);
        $analysis->method('insertEvents')->willReturn([
            new MatchEvent(
                id: 101,
                matchId: 1,
                matchVideoId: null,
                playerUserId: 12,
                setNumber: 1,
                rallyNumber: 1,
                skill: 'attack',
                evaluation: 'kill',
                zoneFrom: null,
                zoneTo: null,
                videoTimestampSec: 15,
                description: 'Attack kill',
                createdBy: 3,
                createdAt: new \DateTimeImmutable('2026-02-01T18:05:00+00:00'),
                teamSide: 'club',
                rotation: 6,
                pointAwardedTo: 'club',
            ),
        ]);
        $analysis->method('findEventsByMatchId')->willReturn([]);
        $analysis->method('findPlayerMatchStats')->willReturn([]);
        $analysis->expects(self::once())
            ->method('upsertSetScore')
            ->with(1, 1, 1, 0)
            ->willReturn(new MatchSet(1, 1, 1, 1, 0, null));
        $analysis->expects(self::once())->method('rebuildPlayerMatchStatsFromEvents')->with(1);
        $analysis->expects(self::once())
            ->method('upsertSession')
            ->willReturnCallback(static function (int $matchId, array $data) use (&$capturedSession, $session): \App\Model\AnalysisSession {
                $capturedSession = $data;
                return $session;
            });

        $pdo = new FakePdo();
        $service = new RallyAnalysisService(
            $pdo,
            $matches,
            $videos,
            $analysis,
            $this->createStub(AuditLogRepositoryInterface::class),
        );

        $response = $service->recordRally(1, [
            'set_number' => 1,
            'point_awarded_to' => 'club',
            'steps' => [
                [
                    'team_side' => 'club',
                    'skill' => 'attack',
                    'evaluation' => 'kill',
                    'player_user_id' => 12,
                    'video_timestamp_sec' => 15,
                ],
            ],
        ], $analyst);

        self::assertTrue($response['ok']);
        self::assertSame(1, $pdo->commitCount);
        self::assertIsArray($capturedSession);
        self::assertSame(1, $capturedSession['current_rotation']);
        self::assertSame('club', $capturedSession['current_server']);
    }
}
