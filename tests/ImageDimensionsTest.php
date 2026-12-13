<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Tests;

use Guillaumetissier\ImageResizer\Exceptions\InvalidRangeException;
use Guillaumetissier\ImageResizer\ImageDimensions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ImageDimensionsTest extends TestCase
{
    #[DataProvider('dataConstruct')]
    public function testConstruct(int $height, int $width, ?int $expectedPixels): void
    {
        if (null === $expectedPixels) {
            $this->expectException(InvalidRangeException::class);
        }

        $dimensions = new ImageDimensions($height, $width);

        $this->assertSame($height, $dimensions->getHeight());
        $this->assertSame($width, $dimensions->getWidth());
        $this->assertSame($expectedPixels, $dimensions->getPixels());
    }

    /**
     * @return array<string, array{int, int, int|null}>
     */
    public static function dataConstruct(): array
    {
        return [
            'one pixel' => [1, 1, 1],
            'landscape' => [300, 400, 120000],
            'portrait' => [400, 300, 120000],
            'zero height' => [0, 100, null],
            'zero width' => [100, 0, null],
            'negative height' => [-1, 100, null],
            'negative width' => [100, -1, null],
        ];
    }
}
