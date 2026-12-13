<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Tests\ImageResizer;

use Guillaumetissier\ImageResizer\Constants\Options;
use Guillaumetissier\ImageResizer\Exceptions\CannotCreateImageException;
use Guillaumetissier\ImageResizer\Exceptions\CannotSaveImageException;
use Guillaumetissier\ImageResizer\ImageDimensions;
use Guillaumetissier\ImageResizer\ImageResizer\PngImageResizer;
use Guillaumetissier\ImageResizer\ImageResizerConfig;
use Guillaumetissier\PathUtilities\Path;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PngImageResizerTest extends TestCase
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
        $this->sourceFile = sys_get_temp_dir().'/source.png';
        $this->targetFile = sys_get_temp_dir().'/target.png';

        $image = imagecreatetruecolor(120, 80);

        imagealphablending($image, false);
        imagesavealpha($image, true);

        imagepng($image, $this->sourceFile);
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

    public function testResizePngImage(): void
    {
        $resizer = new PngImageResizer(self::$config, []);
        $newDimensions = new ImageDimensions(40, 60); // height, width
        $resizer->resize(new Path($this->sourceFile), new Path($this->targetFile), $newDimensions);

        $this->assertFileExists($this->targetFile);
        $infos = getimagesize($this->targetFile) ?: self::fail('Cannot read the size of the resized image.');
        $this->assertSame(60, $infos[0]); // width
        $this->assertSame(40, $infos[1]); // height
    }

    public function testResizePngWithCustomQuality(): void
    {
        $resizer = new PngImageResizer(self::$config, [Options::QUALITY->value => 80]);
        $resizer->resize(new Path($this->sourceFile), new Path($this->targetFile), new ImageDimensions(40, 60));

        $this->assertFileExists($this->targetFile);
    }

    public function testCannotCreateImageThrowsException(): void
    {
        $this->expectException(CannotCreateImageException::class);

        $resizer = new PngImageResizer(self::$config, []);
        $resizer->resize(
            new Path('/path/to/nonexistent.png'),
            new Path($this->targetFile),
            new ImageDimensions(10, 10)
        );
    }

    public function testCannotSaveImageThrowsException(): void
    {
        $this->expectException(CannotSaveImageException::class);

        $resizer = new PngImageResizer(self::$config, []);
        $resizer->resize(
            new Path($this->sourceFile),
            new Path('/invalid/path/target.png'),
            new ImageDimensions(10, 10)
        );
    }

    #[DataProvider('dataResize')]
    public function testResize(bool $palette, int $width, int $height): void
    {
        // 100x100 image: transparent background, opaque red square from (25, 25) to (74, 74).
        if ($palette) {
            $image = imagecreate(100, 100);
            $white = self::allocated(imagecolorallocate($image, 255, 255, 255));
            imagecolortransparent($image, $white);
            $red = self::allocated(imagecolorallocate($image, 255, 0, 0));
        } else {
            $image = imagecreatetruecolor(100, 100);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagefill(
                image: $image,
                x: 0,
                y: 0,
                color: self::allocated(imagecolorallocatealpha(image: $image, red: 255, green: 255, blue: 255, alpha: 127))
            );
            $red = self::allocated(imagecolorallocatealpha($image, 255, 0, 0, 0));
        }
        imagefilledrectangle(image: $image, x1: 25, y1: 25, x2: 74, y2: 74, color: $red);
        imagepng($image, $this->sourceFile);

        $resizer = new PngImageResizer(self::$config, []);
        $resizer->resize(new Path($this->sourceFile), new Path($this->targetFile), new ImageDimensions($height, $width));

        $result = imagecreatefrompng($this->targetFile) ?: self::fail('Cannot read the resized image.');

        $this->assertSame($width, imagesx($result));
        $this->assertSame($height, imagesy($result));
        // The fixed point interpolation of GD may give 126 instead of 127 (fully transparent).
        $this->assertGreaterThanOrEqual(126, imagecolorsforindex($result, self::pixel($result, 0, 0))['alpha']);
        $this->assertGreaterThanOrEqual(126, imagecolorsforindex($result, self::pixel($result, $width - 1, $height - 1))['alpha']);
        $center = imagecolorsforindex($result, self::pixel($result, intdiv($width, 2), intdiv($height, 2)));
        $this->assertSame(0, $center['alpha']);
        $this->assertEqualsWithDelta(255, $center['red'], 3);
        $this->assertEqualsWithDelta(0, $center['green'], 3);
        $this->assertEqualsWithDelta(0, $center['blue'], 3);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function dataResize(): array
    {
        return [
            'true color, downscale' => [false, 50, 50],
            'true color, upscale' => [false, 200, 150],
            'palette, downscale' => [true, 50, 50],
            'palette, odd dimensions' => [true, 37, 23],
        ];
    }

    /**
     * The quality, from 0 to 100, becomes a PNG compression level from 9 to 0.
     */
    #[DataProvider('dataSave')]
    public function testSave(int $quality): void
    {
        $resizer = new PngImageResizer(self::$config, [Options::QUALITY->value => $quality]);
        $resizer->resize(new Path($this->sourceFile), new Path($this->targetFile), new ImageDimensions(40, 60));

        $infos = getimagesize($this->targetFile) ?: self::fail('Cannot read the size of the resized image.');
        $this->assertSame([60, 40, IMAGETYPE_PNG], [$infos[0], $infos[1], $infos[2]]);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function dataSave(): array
    {
        return [
            'lowest quality' => [0],
            'quality rounded to level 10' => [5],
            'quality rounded to level 9' => [6],
            'medium quality' => [50],
            'highest quality' => [100],
        ];
    }

    private static function pixel(\GdImage $image, int $x, int $y): int
    {
        $color = imagecolorat($image, $x, $y);
        if (false === $color) {
            self::fail('Cannot read a pixel.');
        }

        return $color;
    }

    private static function allocated(int|false $color): int
    {
        if (false === $color) {
            self::fail('Cannot allocate a color.');
        }

        return $color;
    }
}
