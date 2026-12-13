<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\ImageResizer;

use Guillaumetissier\ImageResizer\Exceptions\CannotCreateImageException;
use Guillaumetissier\ImageResizer\Exceptions\CannotSaveImageException;
use Guillaumetissier\ImageResizer\ImageDimensions;

final class GifImageResizer extends AbstractImageResizer
{
    /**
     * @throws CannotCreateImageException
     */
    protected function setSource(string $source): void
    {
        if (false === ($temp = @imagecreatefromgif($source))) {
            throw new CannotCreateImageException('gif');
        }

        $this->source = $temp;
    }

    /**
     * A GIF has at most one transparent palette entry, and imagescale() loses it.
     * A transparent GIF is therefore scaled palette to palette, with nearest neighbour
     * interpolation, so that every pixel keeps either its color or its transparency.
     *
     * @throws CannotCreateImageException
     */
    protected function scaleImage(ImageDimensions $newDimensions): void
    {
        $source = $this->sourceImage();
        $transparentIndex = imagecolortransparent($source);

        if ($transparentIndex < 0 || $transparentIndex >= imagecolorstotal($source)) {
            parent::scaleImage($newDimensions);

            return;
        }

        $width = $newDimensions->getWidth();
        $height = $newDimensions->getHeight();

        if (false === ($target = @imagecreate($width, $height))) {
            throw new CannotCreateImageException('gif');
        }

        imagepalettecopy($target, $source);

        // Give the transparent entry a color used by no other entry, so that no opaque
        // pixel is mapped to it when the pixels are copied.
        [$red, $green, $blue] = $this->findUnusedColor($source);
        imagecolorset(image: $target, color: $transparentIndex, red: $red, green: $green, blue: $blue);
        imagecolortransparent($target, $transparentIndex);
        imagefilledrectangle(
            image: $target,
            x1: 0,
            y1: 0,
            x2: $width - 1,
            y2: $height - 1,
            color: $transparentIndex
        );

        // Transparent source pixels are skipped, so they stay transparent in the target.
        imagecopyresized(
            dst_image: $target,
            src_image: $source,
            dst_x: 0,
            dst_y: 0,
            src_x: 0,
            src_y: 0,
            dst_width: $width,
            dst_height: $height,
            src_width: imagesx($source),
            src_height: imagesy($source)
        );

        $this->target = $target;
    }

    /**
     * @throws CannotSaveImageException
     */
    protected function save(string $target): void
    {
        if (false === @imagegif($this->targetImage(), $target)) {
            throw new CannotSaveImageException($target);
        }
    }

    /**
     * Find a color which is in none of the palette entries of the image.
     *
     * @return array{int<0, 255>, int<0, 255>, int<0, 255>}
     */
    private function findUnusedColor(\GdImage $image): array
    {
        $used = [];
        for ($index = imagecolorstotal($image) - 1; $index >= 0; --$index) {
            $color = imagecolorsforindex($image, $index);
            $used[($color['red'] << 16) | ($color['green'] << 8) | $color['blue']] = true;
        }

        // A palette has at most 256 entries, so one of the first 257 colors is unused.
        for ($rgb = 0; isset($used[$rgb]); ++$rgb) {
        }

        return [($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF];
    }
}
