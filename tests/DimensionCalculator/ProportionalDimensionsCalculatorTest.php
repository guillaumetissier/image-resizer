<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Tests\DimensionCalculator;

use Guillaumetissier\ImageResizer\DimensionCalculator\ProportionalDimensionsCalculator;
use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;
use Guillaumetissier\ImageResizer\Exceptions\MissingKeyException;
use Guillaumetissier\ImageResizer\ImageDimensions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProportionalDimensionsCalculatorTest extends TestCase
{
    public function testCalculateDimensionsAppliesRatio(): void
    {
        $calculator = new ProportionalDimensionsCalculator(['setRatio' => 0.5]);
        $original = new ImageDimensions(400, 800); // height, width
        $result = $calculator->calculateDimensions($original);

        $this->assertInstanceOf(ImageDimensions::class, $result);
        $this->assertSame(200, $result->getHeight());
        $this->assertSame(400, $result->getWidth());
    }

    public function testMissingRatioThrowsException(): void
    {
        $this->expectException(MissingKeyException::class);

        new ProportionalDimensionsCalculator([]);
    }

    public function testNonNumericRatioThrowsException(): void
    {
        $this->expectException(InvalidTypeException::class);

        new ProportionalDimensionsCalculator(['setRatio' => 'abc']);
    }

    public function testRatioAsNumericStringThrowsException(): void
    {
        $this->expectException(InvalidTypeException::class);

        new ProportionalDimensionsCalculator(['setRatio' => '2']);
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
        $result = (new ProportionalDimensionsCalculator($transformations))->calculateDimensions(new ImageDimensions($height, $width));

        $this->assertSame($expectedHeight, $result->getHeight());
        $this->assertSame($expectedWidth, $result->getWidth());
    }

    /**
     * @return array<string, array{array<string, mixed>, int, int, int, int}>
     */
    public static function dataCalculateDimensions(): array
    {
        return [
            'half' => [['setRatio' => 0.5], 400, 800, 200, 400],
            'double' => [['setRatio' => 2], 400, 800, 800, 1600],
            'rounded' => [['setRatio' => 0.25], 10, 10, 3, 3],
            'dimensions rounded to 0 are kept at 1' => [['setRatio' => 0.1], 4, 4, 1, 1],
        ];
    }
}
