<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\DimensionCalculator;

use Guillaumetissier\ImageResizer\Constants\EnumKeyedArray;
use Guillaumetissier\ImageResizer\Constants\Transformations;
use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;
use Guillaumetissier\ImageResizer\Exceptions\MissingKeyException;
use Guillaumetissier\ImageResizer\ImageDimensions;

final class ProportionalDimensionsCalculator implements DimensionCalculatorInterface
{
    private float $ratio;

    /**
     * @param array<string, mixed> $transformations Transformations indexed by Transformations values; setRatio (int|float) is required
     *
     * @throws MissingKeyException
     * @throws InvalidTypeException
     */
    public function __construct(array $transformations)
    {
        $array = new EnumKeyedArray($transformations);
        $this->ratio = $array->floatValue(Transformations::SET_RATIO);
    }

    public function calculateDimensions(ImageDimensions $originalDimensions): ImageDimensions
    {
        return new ImageDimensions(
            max(1, (int) round($this->ratio * $originalDimensions->getHeight())),
            max(1, (int) round($this->ratio * $originalDimensions->getWidth())),
        );
    }
}
