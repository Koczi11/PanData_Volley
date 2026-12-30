<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\FileUploadException;
use App\Service\FileUploadService;
use PHPUnit\Framework\TestCase;

final class FileUploadServiceTest extends TestCase
{
    private string $tempRoot;
    private FileUploadService $service;

    protected function setUp(): void
    {
        $this->tempRoot = sys_get_temp_dir() . '/pandata-upload-test-' . bin2hex(random_bytes(6));
        mkdir($this->tempRoot . '/uploads/avatars', 0755, true);
        mkdir($this->tempRoot . '/uploads/clubs', 0755, true);

        $this->service = new FileUploadService(
            publicRoot: $this->tempRoot,
            maxSizeBytes: 102400,
            requireHttpUpload: false,
        );
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempRoot);
    }

    public function testUploadsValidPngAndReplacesPreviousAvatar(): void
    {
        $sourcePng = $this->createTempImage('png');
        $firstPath = $this->service->uploadAvatar([
            'name' => 'avatar.png',
            'type' => 'image/png',
            'tmp_name' => $sourcePng,
            'error' => UPLOAD_ERR_OK,
            'size' => (int) filesize($sourcePng),
        ]);

        self::assertMatchesRegularExpression('#^/uploads/avatars/[a-f0-9]{32}\.png$#', $firstPath);
        self::assertFileExists($this->tempRoot . $firstPath);

        $secondPng = $this->createTempImage('png');
        $secondPath = $this->service->uploadAvatar([
            'name' => 'avatar2.png',
            'type' => 'image/png',
            'tmp_name' => $secondPng,
            'error' => UPLOAD_ERR_OK,
            'size' => (int) filesize($secondPng),
        ], $firstPath);

        self::assertNotSame($firstPath, $secondPath);
        self::assertFileDoesNotExist($this->tempRoot . $firstPath);
        self::assertFileExists($this->tempRoot . $secondPath);

        @unlink($sourcePng);
        @unlink($secondPng);
    }

    public function testRejectsPhpPayloadDisguisedAsPng(): void
    {
        $fakePng = $this->tempRoot . '/shell.tmp';
        file_put_contents($fakePng, "<?php echo 'pwned'; ?>");

        $this->expectException(FileUploadException::class);
        $this->service->uploadClubLogo([
            'name' => 'crest.png',
            'type' => 'image/png',
            'tmp_name' => $fakePng,
            'error' => UPLOAD_ERR_OK,
            'size' => (int) filesize($fakePng),
        ]);
    }

    public function testRejectsUnsupportedExtensionAndUploadErrors(): void
    {
        $jpg = $this->createTempImage('jpg');

        try {
            $this->service->uploadAvatar([
                'name' => 'script.php',
                'type' => 'image/jpeg',
                'tmp_name' => $jpg,
                'error' => UPLOAD_ERR_OK,
                'size' => (int) filesize($jpg),
            ]);
            self::fail('Expected FileUploadException for .php extension.');
        } catch (FileUploadException) {
            self::assertTrue(true);
        } finally {
            @unlink($jpg);
        }

        $this->expectException(FileUploadException::class);
        $this->service->uploadAvatar([
            'name' => 'missing.png',
            'type' => 'image/png',
            'tmp_name' => '',
            'error' => UPLOAD_ERR_NO_FILE,
            'size' => 0,
        ]);
    }

    public function testDeleteManagedFileRejectsPathTraversalAndWrongCategory(): void
    {
        self::assertFalse($this->service->deleteManagedFile('/uploads/avatars/../clubs/' . str_repeat('a', 32) . '.png', 'avatars'));
        self::assertFalse($this->service->deleteManagedFile('/uploads/clubs/' . str_repeat('a', 32) . '.png', 'avatars'));
        self::assertFalse($this->service->deleteManagedFile('/uploads/avatars/custom-name.png', 'avatars'));
    }

    private function createTempImage(string $format): string
    {
        $image = imagecreatetruecolor(16, 16);
        $path = $this->tempRoot . '/src-' . bin2hex(random_bytes(4)) . '.' . $format;

        if ($format === 'png') {
            imagepng($image, $path);
        } else {
            imagejpeg($image, $path);
        }
        imagedestroy($image);

        return $path;
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if (is_array($items)) {
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $path = $dir . '/' . $item;
                if (is_dir($path)) {
                    $this->removeDirectory($path);
                } else {
                    @unlink($path);
                }
            }
        }

        @rmdir($dir);
    }
}
