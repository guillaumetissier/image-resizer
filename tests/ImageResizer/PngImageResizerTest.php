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
        $infos = getimagesize($this->targetFile);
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
            imagecolortransparent($image, imagecolorallocate($image, 255, 255, 255));
            $red = imagecolorallocate($image, 255, 0, 0);
        } else {
            $image = imagecreatetruecolor(100, 100);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagefill(
                image: $image,
                x: 0,
                y: 0,
                color: imagecolorallocatealpha(image: $image, red: 255, green: 255, blue: 255, alpha: 127)
            );
            $red = imagecolorallocatealpha($image, 255, 0, 0, 0);
        }
        imagefilledrectangle(image: $image, x1: 25, y1: 25, x2: 74, y2: 74, color: $red);
        imagepng($image, $this->sourceFile);

        $resizer = new PngImageResizer(self::$config, []);
        $resizer->resize(new Path($this->sourceFile), new Path($this->targetFile), new ImageDimensions($height, $width));

        $result = imagecreatefrompng($this->targetFile);

        $this->assertSame($width, imagesx($result));
        $this->assertSame($height, imagesy($result));
        // The fixed point interpolation of GD may give 126 instead of 127 (fully transparent).
        $this->assertGreaterThanOrEqual(126, imagecolorsforindex($result, imagecolorat($result, 0, 0))['alpha']);
        $this->assertGreaterThanOrEqual(126, imagecolorsforindex($result, imagecolorat($result, $width - 1, $height - 1))['alpha']);
        $center = imagecolorsforindex($result, imagecolorat($result, intdiv($width, 2), intdiv($height, 2)));
        $this->assertSame(0, $center['alpha']);
        $this->assertEqualsWithDelta(255, $center['red'], 3);
        $this->assertEqualsWithDelta(0, $center['green'], 3);
        $this->assertEqualsWithDelta(0, $center['blue'], 3);
    }

    public static function dataResize(): array
    {
        return [
            'true color, downscale' => [false, 50, 50],
            'true color, upscale' => [false, 200, 150],
            'palette, downscale' => [true, 50, 50],
            'palette, odd dimensions' => [true, 37, 23],
        ];
    }
}
