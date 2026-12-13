<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Validators;

use Guillaumetissier\ImageResizer\ImageResizerConfig;

final class HeightValidator extends BaseSizeValidator
{
    public function __construct(ImageResizerConfig $config)
    {
        parent::__construct(
            dimension: 'height',
            min: $config->minHeight ?? ImageResizerConfig::ABSOLUTE_MIN_DIMENSION,
            max: $config->maxHeight ?? ImageResizerConfig::ABSOLUTE_MAX_DIMENSION,
        );
    }
}
