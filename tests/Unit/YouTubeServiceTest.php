<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\InvalidYouTubeUrlException;
use App\Service\YouTubeService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class YouTubeServiceTest extends TestCase
{
    private YouTubeService $service;

    protected function setUp(): void
    {
        $this->service = new YouTubeService();
    }

    #[DataProvider('validUrlsProvider')]
    public function testExtractsVideoIdFromValidUrls(string $url, string $expectedId): void
    {
        self::assertSame($expectedId, $this->service->extractVideoId($url));
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function validUrlsProvider(): iterable
    {
        yield 'watch url' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'];
        yield 'watch url with extra params' => ['https://youtube.com/watch?list=PL123&v=abcDEF_12-3&t=42', 'abcDEF_12-3'];
        yield 'mobile watch url' => ['https://m.youtube.com/watch?v=9bZkp7q19f0', '9bZkp7q19f0'];
        yield 'youtu.be short url' => ['https://youtu.be/dQw4w9WgXcQ', 'dQw4w9WgXcQ'];
        yield 'youtu.be with query' => ['https://youtu.be/dQw4w9WgXcQ?si=abcdef', 'dQw4w9WgXcQ'];
        yield 'embed url' => ['https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'];
        yield 'shorts url' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'];
        yield 'nocookie embed url' => ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'];
    }

    public function testParseUrlReturnsCanonicalAndNoCookieEmbed(): void
    {
        $parsed = $this->service->parseUrl('https://youtu.be/dQw4w9WgXcQ');

        self::assertSame('dQw4w9WgXcQ', $parsed['videoId']);
        self::assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $parsed['canonicalUrl']);
        self::assertSame(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?enablejsapi=1&rel=0&playsinline=1',
            $parsed['embedUrl']
        );
    }

    #[DataProvider('invalidUrlsProvider')]
    public function testRejectsInvalidOrUnsafeUrls(string $url): void
    {
        $this->expectException(InvalidYouTubeUrlException::class);
        $this->service->extractVideoId($url);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function invalidUrlsProvider(): iterable
    {
        yield 'empty' => [''];
        yield 'javascript xss' => ['javascript:alert(1)'];
        yield 'non youtube domain' => ['https://evil.example/watch?v=dQw4w9WgXcQ'];
        yield 'short id' => ['https://youtu.be/short'];
        yield 'missing v param' => ['https://www.youtube.com/watch?list=PL123'];
        yield 'playlist only' => ['https://www.youtube.com/playlist?list=PL1234567890'];
        yield 'credentials in url' => ['https://user:pass@youtube.com/watch?v=dQw4w9WgXcQ'];
        yield 'control char' => ["https://youtu.be/dQw4w\x009WgXcQ"];
        yield 'ftp scheme' => ['ftp://youtube.com/watch?v=dQw4w9WgXcQ'];
        yield 'extra path segment on youtu.be' => ['https://youtu.be/dQw4w9WgXcQ/extra'];
    }

    public function testNormalizeAndBuildEmbedRejectInvalidId(): void
    {
        $this->expectException(InvalidYouTubeUrlException::class);
        $this->service->buildEmbedUrl('invalid!');
    }
}
