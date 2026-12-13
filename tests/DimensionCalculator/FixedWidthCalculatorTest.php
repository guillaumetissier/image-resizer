<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Tests\DimensionCalculator;

use Guillaumetissier\ImageResizer\DimensionCalculator\FixedWidthCalculator;
use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;
use Guillaumetissier\ImageResizer\Exceptions\MissingKeyException;
use Guillaumetissier\ImageResizer\ImageDimensions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FixedWidthCalculatorTest extends TestCase
{
    public function testCalculateDimensionsKeepsAspectRatio(): void
    {
        $calculator = new FixedWidthCalculator(['setWidth' => 200]);
        $original = new ImageDimensions(400, 800);
        $result = $calculator->calculateDimensions($original);

        $this->assertInstanceOf(ImageDimensions::class, $result);
        $this->assertSame(100, $result->getHeight());
        $this->assertSame(200, $result->getWidth());
    }

    public function testMissingHeightThrowsException(): void
    {
        $this->expectException(MissingKeyException::class);

        new FixedWidthCalculator([]);
    }

    public function testNonIntegerHeightThrowsException(): void
    {
        $this->expectException(InvalidTypeException::class);

        new FixedWidthCalculator(['setWidth' => '200']);
    }

    /**
     * @param array<string, mixed> $transformations
     */
    #[DataProvider('dataCalculateDimensions')]
    public function testCalculateDimensions(
        array $transformations,
        int $height,
        int $width,
        int $expectedHeight,
        int $expectedWidth,
    ): void {
        $result = (new FixedWidthCalculator($transformations))->calculateDimensions(new ImageDimensions($height, $width));

        $this->assertSame($expectedHeight, $result->getHeight());
        $this->assertSame($expectedWidth, $result->getWidth());
    }

    /**
     * @return array<string, array{array<string, mixed>, int, int, int, int}>
     */
    public static function dataCalculateDimensions(): array
    {
        return [
            'downscale' => [['setWidth' => 200], 400, 800, 100, 200],
            'upscale' => [['setWidth' => 1600], 400, 800, 800, 1600],
            'height rounded to 1' => [['setWidth' => 100], 10, 2000, 1, 100],
            'height rounded to 0 is kept at 1' => [['setWidth' => 100], 10, 4000, 1, 100],
        ];
    }
}
