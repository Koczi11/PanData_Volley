<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AppController;
use App\Http\ErrorResponder;
use App\Http\Request;
use App\Routing;
use PHPUnit\Framework\TestCase;

final class RoutingTest extends TestCase
{
    public function testDispatchesStaticIntAndRegexRoutes(): void
    {
        $calls = [];
        $controller = new class ($calls) extends AppController {
            /** @param list<string> $calls */
            public function __construct(public array &$calls)
            {
            }

            public function listClubs(): void
            {
                $this->calls[] = 'list';
            }

            public function showClub(int $id): void
            {
                $this->calls[] = 'id:' . $id;
            }

            public function showBySlug(string $slug): void
            {
                $this->calls[] = 'slug:' . $slug;
            }
        };

        $routing = new Routing(
            static fn (): AppController => $controller,
            new ErrorResponder(sys_get_temp_dir()),
        );
        $routing->get('/clubs', $controller::class, 'listClubs');
        $routing->get('/clubs/{id}', $controller::class, 'showClub');
        $routing->get('/clubs/slug/{slug:[a-z0-9-]+}', $controller::class, 'showBySlug');

        $routing->dispatch(new Request('GET', '/clubs', '/clubs'));
        $routing->dispatch(new Request('GET', '/clubs/42', '/clubs/42'));
        $routing->dispatch(new Request('GET', '/clubs/slug/pandata-krakow', '/clubs/slug/pandata-krakow'));

        self::assertSame(['list', 'id:42', 'slug:pandata-krakow'], $calls);
    }

    public function testReturns400OnInvalidParam404OnMissingAnd405OnWrongMethod(): void
    {
        $controller = new class extends AppController {
            public function showClub(int $id): void
            {
            }
        };

        $routing = new Routing(
            static fn (): AppController => $controller,
            new ErrorResponder(sys_get_temp_dir()),
        );
        $routing->get('/clubs/{id}', $controller::class, 'showClub');

        $badIdOutput = $this->captureJsonDispatch($routing, new Request('GET', '/clubs/abc', '/clubs/abc', headers: ['accept' => 'application/json']));
        self::assertSame(400, $badIdOutput['error']['status']);

        $zeroIdOutput = $this->captureJsonDispatch($routing, new Request('GET', '/clubs/0', '/clubs/0', headers: ['accept' => 'application/json']));
        self::assertSame(400, $zeroIdOutput['error']['status']);

        $notFoundOutput = $this->captureJsonDispatch($routing, new Request('GET', '/missing', '/missing', headers: ['accept' => 'application/json']));
        self::assertSame(404, $notFoundOutput['error']['status']);

        $methodNotAllowedOutput = $this->captureJsonDispatch($routing, new Request('DELETE', '/clubs/5', '/clubs/5', headers: ['accept' => 'application/json']));
        self::assertSame(405, $methodNotAllowedOutput['error']['status']);

        $malformedUri = $this->captureJsonDispatch($routing, new Request('GET', '/clubs', '/clubs', headers: ['accept' => 'application/json'], hasValidUri: false));
        self::assertSame(400, $malformedUri['error']['status']);
    }

    /**
     * @return array<string, mixed>
     */
    private function captureJsonDispatch(Routing $routing, Request $request): array
    {
        ob_start();
        $routing->dispatch($request);
        $raw = (string) ob_get_clean();

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
