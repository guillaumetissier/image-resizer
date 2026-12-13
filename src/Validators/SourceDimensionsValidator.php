<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Validators;

use Guillaumetissier\ImageResizer\Exceptions\InvalidRangeException;
use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;
use Guillaumetissier\ImageResizer\ImageDimensions;
use Guillaumetissier\ImageResizer\ImageResizerConfig;

/**
 * Validates the size of a source image before it is loaded in memory.
 *
 * GD decompresses the whole image, so a small file with huge dimensions
 * (a "decompression bomb") can exhaust the memory of the PHP process.
 */
final class SourceDimensionsValidator implements ValidatorInterface
{
    private readonly ?int $maxPixels;

    public function __construct(ImageResizerConfig $config)
    {
        $this->maxPixels = $config->maxSourcePixels;
    }

    /**
     * Validate that the source image has at most maxSourcePixels pixels.
     *
     * @param mixed $value The dimensions of the source image
     *
     * @throws InvalidTypeException  If $value is not an ImageDimensions
     * @throws InvalidRangeException If the source image has too many pixels
     */
    public function validate(mixed $value): void
    {
        if (!$value instanceof ImageDimensions) {
            throw InvalidTypeException::notImageDimensions('Source dimensions', $value);
        }

        if (null !== $this->maxPixels && $value->getPixels() > $this->maxPixels) {
            throw InvalidRangeException::outOfRange('source image pixels', $value->getPixels(), 1, $this->maxPixels);
        }
    }
}
