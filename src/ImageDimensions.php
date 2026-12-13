<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer;

use Guillaumetissier\ImageResizer\Exceptions\InvalidRangeException;

final class ImageDimensions
{
    /**
     * @var positive-int
     */
    private readonly int $height;

    /**
     * @var positive-int
     */
    private readonly int $width;

    /**
     * @throws InvalidRangeException If a dimension is lower than 1 pixel
     */
    public function __construct(int $height, int $width)
    {
        if ($height < 1) {
            throw InvalidRangeException::belowMinimum('height', $height, 1);
        }

        if ($width < 1) {
            throw InvalidRangeException::belowMinimum('width', $width, 1);
        }

        $this->height = $height;
        $this->width = $width;
    }

    /**
     * @return positive-int
     */
    public function getHeight(): int
    {
        return $this->height;
    }

    /**
     * @return positive-int
     */
    public function getWidth(): int
    {
        return $this->width;
    }

    /**
     * @return positive-int
     */
    public function getPixels(): int
    {
        return $this->height * $this->width;
    }
}
