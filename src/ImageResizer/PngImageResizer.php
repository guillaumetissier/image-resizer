<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\ImageResizer;

use Guillaumetissier\ImageResizer\Constants\Options;
use Guillaumetissier\ImageResizer\Exceptions\CannotCreateImageException;
use Guillaumetissier\ImageResizer\Exceptions\CannotSaveImageException;

final class PngImageResizer extends AbstractImageResizer
{
    /**
     * @throws CannotCreateImageException
     */
    protected function setSource(string $source): void
    {
        if (false === ($temp = @imagecreatefrompng($source))) {
            throw new CannotCreateImageException('png');
        }

        // Scaling a palette image loses its transparency: work on a true color copy,
        // where the transparent palette entries become an alpha channel.
        if (!imageistruecolor($temp)) {
            imagepalettetotruecolor($temp);
        }

        $this->source = $temp;
    }

    /**
     * @throws CannotSaveImageException
     */
    protected function save(string $target): void
    {
        // Compression level: from 0 (no compression) to 9.
        $quality = $this->getOption(Options::QUALITY, $this->config->defaultQuality);
        $quality = (int) round((100 - $quality) / 10);

        // Without this flag, GD writes the PNG without its alpha channel.
        imagesavealpha($this->target, true);

        if (false === @imagepng($this->target, $target, $quality)) {
            throw new CannotSaveImageException($target);
        }
    }
}
