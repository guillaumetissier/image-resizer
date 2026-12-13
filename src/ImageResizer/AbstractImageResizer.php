<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\ImageResizer;

use Guillaumetissier\ImageResizer\Constants\Options;
use Guillaumetissier\ImageResizer\Exceptions\CannotCreateImageException;
use Guillaumetissier\ImageResizer\Exceptions\InvalidPathException;
use Guillaumetissier\ImageResizer\ImageDimensions;
use Guillaumetissier\ImageResizer\ImageResizerConfig;
use Guillaumetissier\PathUtilities\Path;

abstract class AbstractImageResizer implements ImageResizerInterface
{
    protected ?\GdImage $source = null;

    protected ?\GdImage $target = null;

    private string $imageType = '';

    /**
     * @param array{
     *     mode?: int,
     *     interlace?: bool,
     *     quality?: int,
     * } $options
     */
    public function __construct(protected readonly ImageResizerConfig $config, private readonly array $options)
    {
    }

    public function resize(Path $source, Path $target, ImageDimensions $newDimensions): void
    {
        try {
            $this->imageType = $this->extractExtension($source);
            $this->validateTarget($target, $this->imageType);
            $this->setSource((string) $source);
            $this->scaleImage($newDimensions);
            $this->interlaceImage();
            $this->save((string) $target);
        } finally {
            $this->cleanup();
        }
    }

    private function validateTarget(Path $target, string $expectedExt): void
    {
        if ($target->isFile() && !$target->permissions()->isWritable()) {
            throw InvalidPathException::notWritable($target);
        }

        if ($expectedExt !== $this->extractExtension($target)) {
            throw InvalidPathException::invalidFormat($target, $expectedExt);
        }
    }

    abstract protected function setSource(string $source): void;

    /**
     * @throws CannotCreateImageException If GD cannot create the scaled image
     */
    protected function scaleImage(ImageDimensions $newDimensions): void
    {
        $target = @imagescale(
            $this->sourceImage(),
            $newDimensions->getWidth(),
            $newDimensions->getHeight(),
            $this->scaleMode()
        );

        if (false === $target) {
            throw new CannotCreateImageException($this->imageType);
        }

        $this->target = $target;
    }

    private function interlaceImage(): void
    {
        @imageinterlace(
            $this->targetImage(),
            $this->interlace()
        );
    }

    abstract protected function save(string $target): void;

    private function cleanup(): void
    {
        foreach (['source', 'target'] as $prop) {
            if ($this->$prop instanceof \GdImage) {
                @imagedestroy($this->$prop);
                $this->$prop = null;
            }
        }
    }

    protected function getOption(Options $optionKey, mixed $default): mixed
    {
        return $this->options[$optionKey->value] ?? $default;
    }

    /**
     * The source image, once loaded by setSource().
     */
    protected function sourceImage(): \GdImage
    {
        return $this->source ?? throw new \LogicException('The source image is not loaded.');
    }

    /**
     * The scaled image, once created by scaleImage().
     */
    protected function targetImage(): \GdImage
    {
        return $this->target ?? throw new \LogicException('The target image is not created.');
    }

    protected function scaleMode(): int
    {
        return $this->options[Options::SCALE_MODE->value] ?? IMG_BILINEAR_FIXED;
    }

    protected function interlace(): bool
    {
        return $this->options[Options::INTERLACE->value] ?? $this->config->defaultInterlace;
    }

    protected function quality(): int
    {
        return $this->options[Options::QUALITY->value] ?? $this->config->defaultQuality;
    }

    private function extractExtension(Path $path): string
    {
        return ('jpeg' === ($ext = $path->extension())) ? 'jpg' : $ext;
    }
}
