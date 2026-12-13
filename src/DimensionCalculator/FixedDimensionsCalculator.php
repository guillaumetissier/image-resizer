<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\DimensionCalculator;

use Guillaumetissier\ImageResizer\Constants\EnumKeyedArray;
use Guillaumetissier\ImageResizer\Constants\Transformations;
use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;
use Guillaumetissier\ImageResizer\Exceptions\MissingKeyException;
use Guillaumetissier\ImageResizer\ImageDimensions;

final class FixedDimensionsCalculator implements DimensionCalculatorInterface
{
    private int $height;

    private int $width;

    /**
     * @param array<string, mixed> $transformations Transformations indexed by Transformations values; setWidth and setHeight (int) are required
     *
     * @throws MissingKeyException
     * @throws InvalidTypeException
     */
    public function __construct(array $transformations)
    {
        $array = new EnumKeyedArray($transformations);

        $this->height = $array->intValue(Transformations::SET_HEIGHT);

        $this->width = $array->intValue(Transformations::SET_WIDTH);
    }

    public function calculateDimensions(ImageDimensions $originalDimensions): ImageDimensions
    {
        return new ImageDimensions($this->height, $this->width);
    }
}
