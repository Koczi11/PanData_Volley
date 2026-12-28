<?php

declare(strict_types=1);

namespace App\Service;

final class FileUploadService
{
    public const CATEGORY_CLUBS = 'clubs';
    public const CATEGORY_AVATARS = 'avatars';
    public const DEFAULT_MAX_SIZE_BYTES = 2_097_152; // 2 MB

    /** @var list<string> */
    private const ALLOWED_CATEGORIES = [
        self::CATEGORY_CLUBS,
        self::CATEGORY_AVATARS,
    ];

    /** @var array<string, list<string>> */
    private const ALLOWED_MIME_TO_EXTENSIONS = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];

    /** @var array<string, string> */
    private const MIME_TO_CANONICAL_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private readonly string $publicRoot;

    public function __construct(
        string $publicRoot,
        private readonly int $maxSizeBytes = self::DEFAULT_MAX_SIZE_BYTES,
        private readonly bool $requireHttpUpload = true,
    ) {
        $this->publicRoot = rtrim($publicRoot, '/\\');
        if ($this->publicRoot === '') {
            throw new \InvalidArgumentException('Public root path must not be empty.');
        }

        if ($this->maxSizeBytes <= 0) {
            throw new \InvalidArgumentException('Maximum upload size must be a positive integer.');
        }
    }

    /**
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int} $file
     */
    public function uploadClubLogo(array $file, ?string $previousRelativePath = null): string
    {
        return $this->uploadImage($file, self::CATEGORY_CLUBS, $previousRelativePath);
    }

    /**
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int} $file
     */
    public function uploadAvatar(array $file, ?string $previousRelativePath = null): string
    {
        return $this->uploadImage($file, self::CATEGORY_AVATARS, $previousRelativePath);
    }

    /**
     * Validates and stores an uploaded image under /uploads/{category}/{randomHex}.{ext}.
     * Returns only the relative web path suitable for persisting in PostgreSQL.
     *
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int} $file
     */
    public function uploadImage(array $file, string $category, ?string $previousRelativePath = null): string
    {
        if (!in_array($category, self::ALLOWED_CATEGORIES, true)) {
            throw new \InvalidArgumentException(sprintf('Unsupported upload category "%s".', $category));
        }

        $this->assertUploadErrorOk($file['error']);

        $tmpPath = $file['tmp_name'];
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new FileUploadException('Invalid uploaded file.');
        }

        if ($this->requireHttpUpload && !is_uploaded_file($tmpPath)) {
            throw new FileUploadException('Invalid uploaded file.');
        }

        $diskSize = filesize($tmpPath);
        if ($diskSize === false || $diskSize <= 0) {
            throw new FileUploadException('Uploaded image file is empty.');
        }

        if ($diskSize > $this->maxSizeBytes) {
            $maxMb = rtrim(rtrim(number_format($this->maxSizeBytes / 1_048_576, 1, '.', ''), '0'), '.');
            throw new FileUploadException(sprintf('Uploaded image exceeds the maximum allowed size of %s MB.', $maxMb));
        }

        $originalName = $file['name'];
        if ($originalName === '' || str_contains($originalName, "\0")) {
            throw new FileUploadException('Invalid image filename.');
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($extension, $allowedExtensions, true)) {
            throw new FileUploadException('Only JPG, PNG, and WebP images are allowed.');
        }

        $detectedMime = $this->detectMimeType($tmpPath);
        if (!array_key_exists($detectedMime, self::ALLOWED_MIME_TO_EXTENSIONS)) {
            throw new FileUploadException('Only JPG, PNG, and WebP images are allowed.');
        }

        if (!in_array($extension, self::ALLOWED_MIME_TO_EXTENSIONS[$detectedMime], true)) {
            throw new FileUploadException('Image file extension does not match its actual content type.');
        }

        $imageInfo = @getimagesize($tmpPath);
        if (!is_array($imageInfo) || ($imageInfo[0] ?? 0) <= 0 || ($imageInfo[1] ?? 0) <= 0) {
            throw new FileUploadException('Uploaded file is not a valid image.');
        }

        $targetDir = $this->publicRoot . '/uploads/' . $category;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new FileUploadException('Upload directory is not available.');
        }

        if (!is_writable($targetDir)) {
            throw new FileUploadException('Upload directory is not writable.');
        }

        $canonicalExtension = self::MIME_TO_CANONICAL_EXTENSION[$detectedMime];
        $filename = bin2hex(random_bytes(16)) . '.' . $canonicalExtension;
        $destinationPath = $targetDir . '/' . $filename;

        $stored = $this->requireHttpUpload
            ? move_uploaded_file($tmpPath, $destinationPath)
            : @copy($tmpPath, $destinationPath);

        if (!$stored) {
            throw new FileUploadException('Failed to store uploaded image.');
        }

        @chmod($destinationPath, 0644);

        if ($previousRelativePath !== null && trim($previousRelativePath) !== '') {
            $this->deleteManagedFile($previousRelativePath, $category);
        }

        return '/uploads/' . $category . '/' . $filename;
    }

    /**
     * Safely deletes a previously stored managed upload inside /uploads/{clubs|avatars}/.
     * Rejects path traversal, symlinks, non-matching categories, and non-random filenames.
     */
    public function deleteManagedFile(?string $relativePath, ?string $expectedCategory = null): bool
    {
        if ($relativePath === null) {
            return false;
        }

        $trimmed = trim($relativePath);
        if (
            $trimmed === ''
            || str_contains($trimmed, "\0")
            || str_contains($trimmed, '\\')
            || str_contains($trimmed, '..')
        ) {
            return false;
        }

        if (preg_match('#^/uploads/(clubs|avatars)/([a-f0-9]{32}\.(?:jpg|jpeg|png|webp))$#', $trimmed, $matches) !== 1) {
            return false;
        }

        $category = $matches[1];
        $filename = $matches[2];

        if ($expectedCategory !== null && $category !== $expectedCategory) {
            return false;
        }

        $realCategoryDir = realpath($this->publicRoot . '/uploads/' . $category);
        if ($realCategoryDir === false || !is_dir($realCategoryDir)) {
            return false;
        }

        $fullPath = $realCategoryDir . DIRECTORY_SEPARATOR . $filename;
        if (is_link($fullPath) || !is_file($fullPath)) {
            return false;
        }

        $realDirOfFile = realpath(dirname($fullPath));
        if ($realDirOfFile !== $realCategoryDir) {
            return false;
        }

        return @unlink($fullPath);
    }

    private function assertUploadErrorOk(int $errorCode): void
    {
        if ($errorCode === UPLOAD_ERR_OK) {
            return;
        }

        $maxMb = rtrim(rtrim(number_format($this->maxSizeBytes / 1_048_576, 1, '.', ''), '0'), '.');

        match ($errorCode) {
            UPLOAD_ERR_NO_FILE => throw new FileUploadException('No image file was uploaded.'),
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => throw new FileUploadException(
                sprintf('Uploaded image exceeds the maximum allowed size of %s MB.', $maxMb)
            ),
            UPLOAD_ERR_PARTIAL => throw new FileUploadException('The image upload was interrupted. Please try again.'),
            default => throw new FileUploadException('Image upload failed. Please try again.'),
        };
    }

    private function detectMimeType(string $filePath): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new FileUploadException('Unable to inspect uploaded file type.');
        }

        try {
            $detected = finfo_file($finfo, $filePath);
        } finally {
            finfo_close($finfo);
        }

        if (!is_string($detected) || $detected === '') {
            throw new FileUploadException('Unable to inspect uploaded file type.');
        }

        return strtolower(trim($detected));
    }
}
