<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Validators;

use Guillaumetissier\ImageResizer\ImageResizerConfig;

final class ValidatorFactory implements ValidatorFactoryInterface
{
    /**
     * @throws \InvalidArgumentException If $validatorName is not a validator of this library
     */
    public function create(string $validatorName, ImageResizerConfig $config): ValidatorInterface
    {
        return match ($validatorName) {
            HeightValidator::class => new HeightValidator($config),
            WidthValidator::class => new WidthValidator($config),
            QualityValidator::class => new QualityValidator($config),
            RatioValidator::class => new RatioValidator($config),
            InterlaceValidator::class => new InterlaceValidator(),
            ScaleModeValidator::class => new ScaleModeValidator(),
            SourceDimensionsValidator::class => new SourceDimensionsValidator($config),
            SourceFileValidator::class => new SourceFileValidator(),
            TargetDirValidator::class => new TargetDirValidator(),
            default => throw new \InvalidArgumentException("Unknown validator: $validatorName"),
        };
    }
}
