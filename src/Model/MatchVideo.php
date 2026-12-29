<?php

declare(strict_types=1);

namespace App\Model;

final readonly class MatchVideo
{
    public function __construct(
        public int $id,
        public int $matchId,
        public ?int $uploadedBy,
        public string $title,
        public string $cameraAngle,
        public string $youtubeUrl,
        public string $youtubeVideoId,
        public ?int $durationSeconds,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            matchId: (int) $row['match_id'],
            uploadedBy: isset($row['uploaded_by']) ? (int) $row['uploaded_by'] : null,
            title: (string) $row['title'],
            cameraAngle: (string) ($row['camera_angle'] ?? 'main'),
            youtubeUrl: (string) $row['youtube_url'],
            youtubeVideoId: (string) $row['youtube_video_id'],
            durationSeconds: isset($row['duration_seconds']) ? (int) $row['duration_seconds'] : null,
            createdAt: new \DateTimeImmutable((string) $row['created_at']),
        );
    }

    public function embedUrl(): string
    {
        return sprintf('https://www.youtube-nocookie.com/embed/%s?enablejsapi=1&rel=0&playsinline=1', rawurlencode($this->youtubeVideoId));
    }

    public function cameraAngleLabel(): string
    {
        return match ($this->cameraAngle) {
            'main' => 'Main Court',
            'behind_court' => 'Behind Court',
            'sideline' => 'Sideline',
            'tactical' => 'Tactical',
            'broadcast' => 'Broadcast',
            default => 'Other',
        };
    }

    public function formattedDuration(): ?string
    {
        if ($this->durationSeconds === null || $this->durationSeconds <= 0) {
            return null;
        }

        $hours = intdiv($this->durationSeconds, 3600);
        $minutes = intdiv($this->durationSeconds % 3600, 60);
        $seconds = $this->durationSeconds % 60;

        if ($hours > 0) {
            return sprintf('%d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'matchId' => $this->matchId,
            'uploadedBy' => $this->uploadedBy,
            'title' => $this->title,
            'cameraAngle' => $this->cameraAngle,
            'cameraAngleLabel' => $this->cameraAngleLabel(),
            'youtubeUrl' => $this->youtubeUrl,
            'youtubeVideoId' => $this->youtubeVideoId,
            'embedUrl' => $this->embedUrl(),
            'durationSeconds' => $this->durationSeconds,
            'formattedDuration' => $this->formattedDuration(),
            'createdAt' => $this->createdAt->format(\DateTimeInterface::ATOM),
        ];
    }
}
