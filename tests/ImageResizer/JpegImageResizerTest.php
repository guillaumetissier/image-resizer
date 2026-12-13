<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Tests\ImageResizer;

use Guillaumetissier\ImageResizer\Constants\Options;
use Guillaumetissier\ImageResizer\Exceptions\CannotCreateImageException;
use Guillaumetissier\ImageResizer\Exceptions\CannotSaveImageException;
use Guillaumetissier\ImageResizer\ImageDimensions;
use Guillaumetissier\ImageResizer\ImageResizer\JpegImageResizer;
use Guillaumetissier\ImageResizer\ImageResizerConfig;
use Guillaumetissier\PathUtilities\Path;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class JpegImageResizerTest extends TestCase
{
    private static ImageResizerConfig $config;

    private string $sourceFile;

    private string $targetFile;

    public static function setUpBeforeClass(): void
    {
        self::$config = new ImageResizerConfig();
    }

    protected function setUp(): void
    {
        $this->sourceFile = sys_get_temp_dir().'/source.jpg';
        $this->targetFile = sys_get_temp_dir().'/target.jpg';

        $image = imagecreatetruecolor(120, 80);
        imagejpeg($image, $this->sourceFile, 90);
        imagedestroy($image);
    }

    protected function tearDown(): void
    {
        if (is_file($this->sourceFile)) {
            unlink($this->sourceFile);
        }

        if (is_file($this->targetFile)) {
            unlink($this->targetFile);
        }
    }

    public function testResizeJpegImage(): void
    {
        $resizer = new JpegImageResizer(self::$config, []);
        $newDimensions = new ImageDimensions(40, 60); // height, width
        $resizer->resize(new Path($this->sourceFile), new Path($this->targetFile), $newDimensions);

        $this->assertFileExists($this->targetFile);
        $infos = getimagesize($this->targetFile) ?: self::fail('Cannot read the size of the resized image.');
        $this->assertSame(60, $infos[0]); // width
        $this->assertSame(40, $infos[1]); // height
    }

    public function testResizeJpegWithCustomQuality(): void
    {
        $resizer = new JpegImageResizer(self::$config, [Options::QUALITY->value => 50]);
        $resizer->resize(
            new Path($this->sourceFile),
            new Path($this->targetFile),
            new ImageDimensions(40, 60)
        );

        $this->assertFileExists($this->targetFile);
    }

    public function testCannotCreateImageThrowsException(): void
    {
        $this->expectException(CannotCreateImageException::class);

        $resizer = new JpegImageResizer(self::$config, []);
        $resizer->resize(
            new Path('/path/to/nonexistent.jpg'),
            new Path($this->targetFile),
            new ImageDimensions(10, 10)
        );
    }

    public function testCannotSaveImageThrowsException(): void
    {
        $this->expectException(CannotSaveImageException::class);

        $resizer = new JpegImageResizer(self::$config, []);
        $resizer->resize(
            new Path($this->sourceFile),
            new Path('/invalid/path/target.jpg'),
            new ImageDimensions(10, 10)
        );
    }

    /**
     * @param class-string<\Throwable>|null $expectedException
     */
    #[DataProvider('dataResize')]
    public function testResize(int $height, int $width, ?string $expectedException): void
    {
        if (null !== $expectedException) {
            $this->expectException($expectedException);
        }

        $resizer = new JpegImageResizer(self::$config, []);
        $resizer->resize(new Path($this->sourceFile), new Path($this->targetFile), new ImageDimensions($height, $width));

        $size = getimagesize($this->targetFile) ?: self::fail('Cannot read the size of the resized image.');
        $this->assertSame([$width, $height], [$size[0], $size[1]]);
    }

    /**
     * @return array<string, array{int, int, class-string<\Throwable>|null}>
     */
    public static function dataResize(): array
    {
        return [
            'downscale' => [40, 60, null],
            'one pixel' => [1, 1, null],
            // GD refuses to allocate such an image: imagescale() returns false.
            'too large for GD' => [3_200_000, 8000, CannotCreateImageException::class],
        ];
    }
}
