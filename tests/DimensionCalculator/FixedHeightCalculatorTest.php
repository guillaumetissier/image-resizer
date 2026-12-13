<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Tests\DimensionCalculator;

use Guillaumetissier\ImageResizer\DimensionCalculator\FixedHeightCalculator;
use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;
use Guillaumetissier\ImageResizer\Exceptions\MissingKeyException;
use Guillaumetissier\ImageResizer\ImageDimensions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FixedHeightCalculatorTest extends TestCase
{
    public function testCalculateDimensionsKeepsAspectRatio(): void
    {
        $calculator = new FixedHeightCalculator(['setHeight' => 200]);
        $original = new ImageDimensions(400, 800); // height, width
        $result = $calculator->calculateDimensions($original);

        $this->assertInstanceOf(ImageDimensions::class, $result);
        $this->assertSame(200, $result->getHeight());
        $this->assertSame(400, $result->getWidth());
    }

    public function testMissingHeightThrowsException(): void
    {
        $this->expectException(MissingKeyException::class);

        new FixedHeightCalculator([]);
    }

    public function testNonIntegerHeightThrowsException(): void
    {
        $this->expectException(InvalidTypeException::class);

        new FixedHeightCalculator(['setHeight' => '200']);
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
        $result = (new FixedHeightCalculator($transformations))->calculateDimensions(new ImageDimensions($height, $width));

        $this->assertSame($expectedHeight, $result->getHeight());
        $this->assertSame($expectedWidth, $result->getWidth());
    }

    /**
     * @return array<string, array{array<string, mixed>, int, int, int, int}>
     */
    public static function dataCalculateDimensions(): array
    {
        return [
            'downscale' => [['setHeight' => 200], 400, 800, 200, 400],
            'upscale' => [['setHeight' => 800], 400, 800, 800, 1600],
            'width rounded to 1' => [['setHeight' => 100], 2000, 10, 100, 1],
            'width rounded to 0 is kept at 1' => [['setHeight' => 100], 4000, 10, 100, 1],
        ];
    }
}
