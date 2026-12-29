<?php

declare(strict_types=1);

namespace App\Service;

final class YouTubeService
{
    public const VIDEO_ID_PATTERN = '/^[A-Za-z0-9_-]{11}$/';

    private const ERROR_MESSAGE = 'Provide a valid YouTube video URL (youtube.com/watch?v=..., youtu.be/..., embed, or shorts).';

    public function extractVideoId(string $rawUrl): string
    {
        $trimmed = trim($rawUrl);
        if ($trimmed === '' || strlen($trimmed) > 255 || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            throw new InvalidYouTubeUrlException(self::ERROR_MESSAGE);
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts)) {
            throw new InvalidYouTubeUrlException(self::ERROR_MESSAGE);
        }

        $scheme = isset($parts['scheme']) ? strtolower((string) $parts['scheme']) : '';
        $host = isset($parts['host']) ? strtolower((string) $parts['host']) : '';
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new InvalidYouTubeUrlException(self::ERROR_MESSAGE);
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidYouTubeUrlException(self::ERROR_MESSAGE);
        }

        $path = isset($parts['path']) ? (string) $parts['path'] : '';

        if ($host === 'youtu.be') {
            $candidate = trim($path, '/');
            if ($candidate === '' || str_contains($candidate, '/') || !$this->isValidVideoId($candidate)) {
                throw new InvalidYouTubeUrlException(self::ERROR_MESSAGE);
            }

            return $candidate;
        }

        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            $normalizedPath = rtrim($path, '/');
            if ($normalizedPath === '/watch') {
                $query = isset($parts['query']) ? (string) $parts['query'] : '';
                if ($query === '') {
                    throw new InvalidYouTubeUrlException(self::ERROR_MESSAGE);
                }

                $params = [];
                parse_str($query, $params);
                $vParam = $params['v'] ?? null;
                if (!is_string($vParam) || !$this->isValidVideoId($vParam)) {
                    throw new InvalidYouTubeUrlException(self::ERROR_MESSAGE);
                }

                return $vParam;
            }

            if (preg_match('~^/(?:embed|shorts)/([A-Za-z0-9_-]{11})/?$~', $path, $matches) === 1) {
                return $matches[1];
            }

            throw new InvalidYouTubeUrlException(self::ERROR_MESSAGE);
        }

        if (in_array($host, ['youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            if (preg_match('~^/embed/([A-Za-z0-9_-]{11})/?$~', $path, $matches) === 1) {
                return $matches[1];
            }

            throw new InvalidYouTubeUrlException(self::ERROR_MESSAGE);
        }

        throw new InvalidYouTubeUrlException(self::ERROR_MESSAGE);
    }

    public function isValidVideoId(string $videoId): bool
    {
        return preg_match(self::VIDEO_ID_PATTERN, $videoId) === 1;
    }

    public function normalizeWatchUrl(string $videoId): string
    {
        if (!$this->isValidVideoId($videoId)) {
            throw new InvalidYouTubeUrlException('Invalid YouTube video identifier.');
        }

        return 'https://www.youtube.com/watch?v=' . $videoId;
    }

    public function buildEmbedUrl(string $videoId): string
    {
        if (!$this->isValidVideoId($videoId)) {
            throw new InvalidYouTubeUrlException('Invalid YouTube video identifier.');
        }

        return 'https://www.youtube-nocookie.com/embed/' . $videoId . '?enablejsapi=1&rel=0&playsinline=1';
    }

    /**
     * @return array{videoId: string, canonicalUrl: string, embedUrl: string}
     */
    public function parseUrl(string $rawUrl): array
    {
        $videoId = $this->extractVideoId($rawUrl);

        return [
            'videoId' => $videoId,
            'canonicalUrl' => $this->normalizeWatchUrl($videoId),
            'embedUrl' => $this->buildEmbedUrl($videoId),
        ];
    }
}
