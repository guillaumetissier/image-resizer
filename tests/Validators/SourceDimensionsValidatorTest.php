<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Tests\Validators;

use Guillaumetissier\ImageResizer\Exceptions\InvalidRangeException;
use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;
use Guillaumetissier\ImageResizer\ImageDimensions;
use Guillaumetissier\ImageResizer\ImageResizerConfig;
use Guillaumetissier\ImageResizer\Validators\SourceDimensionsValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SourceDimensionsValidatorTest extends TestCase
{
    /**
     * @param class-string<\Throwable>|null $expectedException
     */
    #[DataProvider('dataValidate')]
    public function testValidate(?int $maxSourcePixels, mixed $value, ?string $expectedException): void
    {
        $validator = new SourceDimensionsValidator(new ImageResizerConfig(['maxSourcePixels' => $maxSourcePixels]));

        if (null === $expectedException) {
            $this->expectNotToPerformAssertions();
        } else {
            $this->expectException($expectedException);
        }

        $validator->validate($value);
    }

    /**
     * @return array<string, array{int|null, mixed, class-string<\Throwable>|null}>
     */
    public static function dataValidate(): array
    {
        return [
            'no limit' => [null, new ImageDimensions(50000, 50000), null],
            'below the limit' => [10000, new ImageDimensions(99, 100), null],
            'at the limit' => [10000, new ImageDimensions(100, 100), null],
            'above the limit' => [10000, new ImageDimensions(100, 101), InvalidRangeException::class],
            'decompression bomb' => [40_000_000, new ImageDimensions(15000, 15000), InvalidRangeException::class],
            'not dimensions' => [10000, [100, 100], InvalidTypeException::class],
        ];
    }
}
