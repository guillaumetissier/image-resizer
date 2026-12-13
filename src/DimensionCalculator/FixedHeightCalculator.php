<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\DimensionCalculator;

use Guillaumetissier\ImageResizer\Constants\EnumKeyedArray;
use Guillaumetissier\ImageResizer\Constants\Transformations;
use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;
use Guillaumetissier\ImageResizer\Exceptions\MissingKeyException;
use Guillaumetissier\ImageResizer\ImageDimensions;

final class FixedHeightCalculator implements DimensionCalculatorInterface
{
    private int $height;

    /**
     * @param array<string, mixed> $transformations Transformations indexed by Transformations values; setHeight (int) is required
     *
     * @throws MissingKeyException
     * @throws InvalidTypeException
     */
    public function __construct(array $transformations)
    {
        $array = new EnumKeyedArray($transformations);

        $this->height = $array->intValue(Transformations::SET_HEIGHT);
    }

    public function calculateDimensions(ImageDimensions $originalDimensions): ImageDimensions
    {
        return new ImageDimensions(
            $this->height,
            max(1, (int) round($this->height * $originalDimensions->getWidth() / $originalDimensions->getHeight()))
        );
    }
}
