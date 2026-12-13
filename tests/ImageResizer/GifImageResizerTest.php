<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Tests\ImageResizer;

use Guillaumetissier\ImageResizer\Constants\Options;
use Guillaumetissier\ImageResizer\Exceptions\CannotCreateImageException;
use Guillaumetissier\ImageResizer\Exceptions\CannotSaveImageException;
use Guillaumetissier\ImageResizer\ImageDimensions;
use Guillaumetissier\ImageResizer\ImageResizer\GifImageResizer;
use Guillaumetissier\ImageResizer\ImageResizerConfig;
use Guillaumetissier\PathUtilities\Path;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GifImageResizerTest extends TestCase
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
        $this->sourceFile = sys_get_temp_dir().'/source.gif';
        $this->targetFile = sys_get_temp_dir().'/target.gif';

        $image = imagecreatetruecolor(100, 50);
        imagegif($image, $this->sourceFile);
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

    public function testResizeGifImage(): void
    {
        $resizer = new GifImageResizer(self::$config, []);
        $newDimensions = new ImageDimensions(25, 50); // height, width
        $resizer->resize(new Path($this->sourceFile), new Path($this->targetFile), $newDimensions);

        $this->assertFileExists($this->targetFile);

        $infos = getimagesize($this->targetFile) ?: self::fail('Cannot read the size of the resized image.');

        $this->assertSame(50, $infos[0]); // width
        $this->assertSame(25, $infos[1]); // height
    }

    public function testCannotCreateImageThrowsException(): void
    {
        $this->expectException(CannotCreateImageException::class);

        $resizer = new GifImageResizer(self::$config, []);
        $resizer->resize(new Path('/path/to/nonexistent.gif'), new Path($this->targetFile), new ImageDimensions(10, 10));
    }

    public function testCannotSaveImageThrowsException(): void
    {
        $this->expectException(CannotSaveImageException::class);

        $resizer = new GifImageResizer(self::$config, []);
        $invalidTarget = '/invalid/path/target.gif';
        $resizer->resize(new Path($this->sourceFile), new Path($invalidTarget), new ImageDimensions(10, 10));
    }

    /**
     * @param array{int<0, 255>, int<0, 255>, int<0, 255>} $transparentColor
     * @param array{int<0, 255>, int<0, 255>, int<0, 255>} $squareColor
     * @param array{mode?: int}                            $options
     */
    #[DataProvider('dataResize')]
    public function testResize(
        int $width,
        int $height,
        array $transparentColor,
        array $squareColor,
        array $options,
    ): void {
        // 100x100 palette image: transparent background, opaque square from (25, 25) to (74, 74).
        $image = imagecreate(100, 100);
        $background = self::allocated(imagecolorallocate($image, ...$transparentColor));
        $square = self::allocated(imagecolorallocate($image, ...$squareColor));
        imagecolortransparent($image, $background);
        imagefilledrectangle(image: $image, x1: 25, y1: 25, x2: 74, y2: 74, color: $square);
        imagegif($image, $this->sourceFile);

        $resizer = new GifImageResizer(self::$config, $options);
        $resizer->resize(new Path($this->sourceFile), new Path($this->targetFile), new ImageDimensions($height, $width));

        $result = imagecreatefromgif($this->targetFile) ?: self::fail('Cannot read the resized image.');
        $transparentIndex = imagecolortransparent($result);

        $this->assertSame($width, imagesx($result));
        $this->assertSame($height, imagesy($result));
        $this->assertGreaterThanOrEqual(0, $transparentIndex);
        $this->assertSame($transparentIndex, imagecolorat($result, 0, 0));
        $this->assertSame($transparentIndex, imagecolorat($result, $width - 1, $height - 1));

        $center = self::pixel($result, intdiv($width, 2), intdiv($height, 2));
        $this->assertNotSame($transparentIndex, $center);
        $color = imagecolorsforindex($result, $center);
        $this->assertSame($squareColor, [$color['red'], $color['green'], $color['blue']]);
    }

    /**
     * @return array<array<mixed>>
     */
    public static function dataResize(): array
    {
        return [
            'downscale' => [50, 50, [255, 0, 255], [255, 0, 0], []],
            'upscale' => [200, 150, [255, 0, 255], [255, 0, 0], []],
            'odd dimensions' => [37, 23, [255, 0, 255], [0, 128, 0], []],
            'bicubic scale mode' => [50, 50, [255, 0, 255], [255, 0, 0], [Options::SCALE_MODE->value => IMG_BICUBIC]],
            'opaque pixels share the transparent color' => [50, 50, [255, 0, 0], [255, 0, 0], []],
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
