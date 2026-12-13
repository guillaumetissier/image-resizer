<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\DimensionCalculator;

use Guillaumetissier\ImageResizer\Constants\ResizeType;

interface DimensionCalculatorFactoryInterface
{
    /**
     * @param array{
     *      setHeight?: int,
     *      setWidth?: int,
     *      setRatio?: int|float
     *  } $transformations
     */
    public function create(ResizeType $resizeType, array $transformations): DimensionCalculatorInterface;
}
