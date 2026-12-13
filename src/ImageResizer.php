<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer;

use Guillaumetissier\ImageResizer\Constants\Options;
use Guillaumetissier\ImageResizer\Constants\ResizeType;
use Guillaumetissier\ImageResizer\Constants\Transformations;
use Guillaumetissier\ImageResizer\DimensionCalculator\DimensionCalculatorFactory;
use Guillaumetissier\ImageResizer\DimensionCalculator\DimensionCalculatorFactoryInterface;
use Guillaumetissier\ImageResizer\DimensionReader\DimensionsReader;
use Guillaumetissier\ImageResizer\DimensionReader\DimensionsReaderInterface;
use Guillaumetissier\ImageResizer\Exceptions\InvalidPathException;
use Guillaumetissier\ImageResizer\Exceptions\InvalidRangeException;
use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;
use Guillaumetissier\ImageResizer\ImageResizer\ImageResizerFactory;
use Guillaumetissier\ImageResizer\ImageResizer\ImageResizerFactoryInterface;
use Guillaumetissier\ImageResizer\Validators\HeightValidator;
use Guillaumetissier\ImageResizer\Validators\InterlaceValidator;
use Guillaumetissier\ImageResizer\Validators\QualityValidator;
use Guillaumetissier\ImageResizer\Validators\RatioValidator;
use Guillaumetissier\ImageResizer\Validators\ScaleModeValidator;
use Guillaumetissier\ImageResizer\Validators\SourceDimensionsValidator;
use Guillaumetissier\ImageResizer\Validators\SourceFileValidator;
use Guillaumetissier\ImageResizer\Validators\TargetDirValidator;
use Guillaumetissier\ImageResizer\Validators\ValidatorFactory;
use Guillaumetissier\ImageResizer\Validators\ValidatorFactoryInterface;
use Guillaumetissier\ImageResizer\Validators\WidthValidator;
use Guillaumetissier\PathUtilities\Path;

final class ImageResizer
{
    private ResizeType $type = ResizeType::PROPORTIONAL;

    private ImageResizerConfig $config;

    /**
     * @var array{
     *     setHeight?: int,
     *     setWidth?: int,
     *     setRatio?: int|float
     * }
     */
    private array $transformations = [];

    /**
     * @var array{
     *     mode?: int,
     *     quality?: int,
     *     interlace?: bool
     * }
     */
    private array $options = [];

    public static function create(?ImageResizerConfig $config = null): self
    {
        return new self(
            new ValidatorFactory(),
            new DimensionsReader(),
            new DimensionCalculatorFactory(),
            new ImageResizerFactory(),
            $config ?? ImageResizerConfig::safe()
        );
    }

    private function __construct(
        private readonly ValidatorFactoryInterface $validatorFactory,
        private readonly DimensionsReaderInterface $imageDimensionsReader,
        private readonly DimensionCalculatorFactoryInterface $dimensionCalculatorFactory,
        private readonly ImageResizerFactoryInterface $imageResizerFactory,
        ?ImageResizerConfig $config = null,
    ) {
        $this->config = $config ?? ImageResizerConfig::safe();
    }

    /**
     * Set the resize type (proportional, fixed width, fixed height, exact).
     *
     * @return self For method chaining
     */
    public function setResizeType(ResizeType $type): self
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Alias for setResizeType() for backward compatibility.
     */
    public function setType(ResizeType $type): self
    {
        return $this->setResizeType($type);
    }

    /**
     * Set multiple transformations at once.
     *
     * @param array{
     *     setHeight?: int,
     *     setWidth?: int,
     *     setRatio?: int|float
     * } $transformations
     *
     * @return self For method chaining
     *
     * @throws InvalidRangeException If value is out of range
     */
    public function setTransformations(array $transformations): self
    {
        foreach ($transformations as $key => $value) {
            $transformation = Transformations::from($key);
            $this->setTransformation($transformation, $value);
        }

        return $this;
    }

    /**
     * Set a single transformation.
     *
     * @param Transformations $transformation The transformation type
     * @param mixed           $value          The transformation value (dimension in pixels or ratio)
     *
     * @return self For method chaining
     *
     * @throws InvalidRangeException If value is out of range
     */
    public function setTransformation(Transformations $transformation, mixed $value): self
    {
        // The validators throw on a value of the wrong type: the assertions only tell it to PHPStan.
        switch ($transformation) {
            case Transformations::SET_WIDTH:
                $this->validatorFactory->create(WidthValidator::class, $this->config)->validate($value);
                assert(is_int($value));
                $this->transformations[Transformations::SET_WIDTH->value] = $value;
                break;
            case Transformations::SET_HEIGHT:
                $this->validatorFactory->create(HeightValidator::class, $this->config)->validate($value);
                assert(is_int($value));
                $this->transformations[Transformations::SET_HEIGHT->value] = $value;
                break;
            case Transformations::SET_RATIO:
                $this->validatorFactory->create(RatioValidator::class, $this->config)->validate($value);
                assert(is_int($value) || is_float($value));
                $this->transformations[Transformations::SET_RATIO->value] = $value;
                break;
        }

        return $this;
    }

    /**
     * Set multiple options at once.
     *
     * @param array{
     *     mode?: int,
     *     quality?: int,
     *     interlace?: bool
     * } $options
     *
     * @return self For method chaining
     */
    public function setOptions(array $options): self
    {
        foreach ($options as $key => $value) {
            $option = Options::from($key);
            $this->setOption($option, $value);
        }

        return $this;
    }

    /**
     * Set a single resize option.
     *
     * @param Options         $option The option to set
     * @param int|bool|string $value  The option value
     *
     * @return self For method chaining
     *
     * @throws InvalidTypeException  If value type is invalid
     * @throws InvalidRangeException If value is out of range
     */
    public function setOption(Options $option, int|bool|string $value): self
    {
        // The validators throw on a value of the wrong type: the assertions only tell it to PHPStan.
        switch ($option) {
            case Options::QUALITY:
                $this->validatorFactory->create(QualityValidator::class, $this->config)->validate($value);
                assert(is_int($value));
                $this->options[Options::QUALITY->value] = $value;
                break;
            case Options::INTERLACE:
                $this->validatorFactory->create(InterlaceValidator::class, $this->config)->validate($value);
                assert(is_bool($value));
                $this->options[Options::INTERLACE->value] = $value;
                break;
            case Options::SCALE_MODE:
                $this->validatorFactory->create(ScaleModeValidator::class, $this->config)->validate($value);
                assert(is_int($value));
                $this->options[Options::SCALE_MODE->value] = $value;
                break;
        }

        return $this;
    }

    /**
     * Resize an image from source to target.
     *
     * @param string      $source Path to the source image
     * @param string|null $target Path to the target image (auto-generated if null)
     *
     * @throws InvalidPathException  If source file doesn't exist
     * @throws InvalidRangeException If the source image is too large, or if the resized image is out of the width or height limits
     */
    public function resize(string $source, ?string $target = null): void
    {
        $sourcePath = new Path($source);

        $this->validatorFactory
            ->create(SourceFileValidator::class, $this->config)
            ->validate($sourcePath);

        if (null !== $target) {
            $targetPath = new Path($target);
            if (!$targetPath->exists()) {
                $this->validatorFactory
                    ->create(TargetDirValidator::class, $this->config)
                    ->validate($targetPath->parent());
            }
        } else {
            $targetPath = $this->addResizedPrefix($sourcePath);
        }

        $oldDimensions = $this->imageDimensionsReader
            ->readDimensions($sourcePath);

        // Refuse a source too large to be loaded in memory, before GD decompresses it.
        $this->validatorFactory
            ->create(SourceDimensionsValidator::class, $this->config)
            ->validate($oldDimensions);

        $newDimensions = $this->dimensionCalculatorFactory
            ->create($this->type, $this->transformations)
            ->calculateDimensions($oldDimensions);

        // The computed dimensions must respect the limits of the configuration too.
        $this->validatorFactory
            ->create(WidthValidator::class, $this->config)
            ->validate($newDimensions->getWidth());
        $this->validatorFactory
            ->create(HeightValidator::class, $this->config)
            ->validate($newDimensions->getHeight());

        $this->imageResizerFactory
            ->create($sourcePath, $this->config, $this->options)
            ->resize($sourcePath, $targetPath, $newDimensions);
    }

    private function addResizedPrefix(Path $file): Path
    {
        return new Path($file->dirname().DIRECTORY_SEPARATOR.'resized-'.$file->basename());
    }
}
