<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Validators;

interface ValidatorInterface
{
    public function validate(mixed $value): void;
}
