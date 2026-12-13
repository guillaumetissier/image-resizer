<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer;

use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;

/**
 * Configuration for ImageResizer.
 *
 * Values out of the absolute limits below are silently adjusted to the nearest valid value.
 * A null minimum or maximum removes that limit: only the absolute limits then apply.
 * A value of the wrong type throws an InvalidTypeException.
 */
final class ImageResizerConfig
{
    public const ABSOLUTE_MIN_DIMENSION = 1;
    public const ABSOLUTE_MAX_DIMENSION = 50000;
    public const ABSOLUTE_MIN_RATIO = 0.01;
    public const ABSOLUTE_MAX_RATIO = 10.0;
    public const ABSOLUTE_MIN_QUALITY = 0;
    public const ABSOLUTE_MAX_QUALITY = 100;

    private const DEFAULT_QUALITY = 80;
    private const DEFAULT_MIN = 100;
    private const DEFAULT_MAX = 2000;

    private const OPTIONS = [
        'minWidth',
        'maxWidth',
        'minHeight',
        'maxHeight',
        'maxSourcePixels',
        'minRatio',
        'maxRatio',
        'minQuality',
        'maxQuality',
        'defaultQuality',
        'defaultInterlace',
    ];

    public ?int $minWidth;

    public ?int $maxWidth;

    public ?int $minHeight;

    public ?int $maxHeight;

    /**
     * Maximum number of pixels (width x height) of a source image, or null for no limit.
     * GD decompresses the whole image in memory, about 5 bytes per pixel or more.
     */
    public ?int $maxSourcePixels;

    public ?float $minRatio;

    public ?float $maxRatio;

    public ?int $minQuality;

    public ?int $maxQuality;

    public int $defaultQuality;

    public bool $defaultInterlace;

    /**
     * Create a new ImageResizerConfig.
     *
     * An unknown option, such as a misspelled one, is ignored with an E_USER_WARNING.
     *
     * @param array{
     *     minWidth?: int|null,
     *     maxWidth?: int|null,
     *     minHeight?: int|null,
     *     maxHeight?: int|null,
     *     maxSourcePixels?: int|null,
     *     minRatio?: float|null,
     *     maxRatio?: float|null,
     *     minQuality?: int|null,
     *     maxQuality?: int|null,
     *     defaultQuality?: int,
     *     defaultInterlace?: bool
     * } $config Configuration array: a missing option takes its default value, a null minimum or maximum removes that limit
     *
     * @throws InvalidTypeException If an option has the wrong type
     *
     * @example
     * $config = new ImageResizerConfig([
     *     'maxWidth' => 4000,
     *     'maxHeight' => 4000,
     *     'defaultQuality' => 85,
     * ]);
     */
    public function __construct(array $config = [])
    {
        self::warnAboutUnknownOptions($config);

        // Constrain dimensions
        $this->minWidth = $this->constrainDimension(self::intOption($config, 'minWidth', self::DEFAULT_MIN));
        $this->maxWidth = $this->constrainDimension(self::intOption($config, 'maxWidth', self::DEFAULT_MAX));
        $this->minHeight = $this->constrainDimension(self::intOption($config, 'minHeight', self::DEFAULT_MIN));
        $this->maxHeight = $this->constrainDimension(self::intOption($config, 'maxHeight', self::DEFAULT_MAX));

        // Ensure min <= max for dimensions
        if (null !== $this->minWidth && null !== $this->maxWidth && $this->minWidth > $this->maxWidth) {
            [$this->minWidth, $this->maxWidth] = [$this->maxWidth, $this->minWidth];
        }
        if (null !== $this->minHeight && null !== $this->maxHeight && $this->minHeight > $this->maxHeight) {
            [$this->minHeight, $this->maxHeight] = [$this->maxHeight, $this->minHeight];
        }

        // Constrain source size
        $maxSourcePixels = self::intOption($config, 'maxSourcePixels', null);
        $this->maxSourcePixels = null === $maxSourcePixels ? null : max(1, $maxSourcePixels);

        // Constrain ratios
        $this->minRatio = $this->constrainRatio(self::floatOption($config, 'minRatio', self::ABSOLUTE_MIN_RATIO));
        $this->maxRatio = $this->constrainRatio(self::floatOption($config, 'maxRatio', self::ABSOLUTE_MAX_RATIO));

        // Ensure min <= max for ratio
        if (null !== $this->minRatio && null !== $this->maxRatio && $this->minRatio > $this->maxRatio) {
            [$this->minRatio, $this->maxRatio] = [$this->maxRatio, $this->minRatio];
        }

        // Constrain qualities
        $this->minQuality = $this->constrainQuality(self::intOption($config, 'minQuality', self::ABSOLUTE_MIN_QUALITY));
        $this->maxQuality = $this->constrainQuality(self::intOption($config, 'maxQuality', self::ABSOLUTE_MAX_QUALITY));
        $this->defaultQuality = $this->constrainQuality(
            self::intOption($config, 'defaultQuality', null) ?? self::DEFAULT_QUALITY
        );

        // Ensure min <= max for quality
        if (null !== $this->minQuality && null !== $this->maxQuality && $this->minQuality > $this->maxQuality) {
            [$this->minQuality, $this->maxQuality] = [$this->maxQuality, $this->minQuality];
        }

        // Ensure defaultQuality is within min/max
        if (null !== $this->minQuality && $this->defaultQuality < $this->minQuality) {
            $this->defaultQuality = $this->minQuality;
        }
        if (null !== $this->maxQuality && $this->defaultQuality > $this->maxQuality) {
            $this->defaultQuality = $this->maxQuality;
        }

        $this->defaultInterlace = self::boolOption($config, 'defaultInterlace') ?? false;
    }

    /**
     * Trigger an E_USER_WARNING for each unknown option, with the closest known option if any.
     *
     * @param array<mixed> $config
     */
    private static function warnAboutUnknownOptions(array $config): void
    {
        foreach (array_keys($config) as $key) {
            $key = (string) $key;
            if (in_array($key, self::OPTIONS, true)) {
                continue;
            }

            $message = "Unknown ImageResizerConfig option '$key', ignored.";
            $closest = self::closestOption($key);
            if (null !== $closest) {
                $message .= " Did you mean '$closest'?";
            }

            trigger_error($message, E_USER_WARNING);
        }
    }

    /**
     * Return the known option closest to $key, if it is close enough to be a typo.
     */
    private static function closestOption(string $key): ?string
    {
        $closest = null;
        $closestDistance = 4;
        foreach (self::OPTIONS as $option) {
            $distance = levenshtein(strtolower($key), strtolower($option));
            if ($distance < $closestDistance) {
                $closest = $option;
                $closestDistance = $distance;
            }
        }

        return $closest;
    }

    /**
     * Read an integer option.
     *
     * @param array<mixed> $config
     *
     * @throws InvalidTypeException If the option is neither null nor an integer
     */
    private static function intOption(array $config, string $key, ?int $default): ?int
    {
        if (!array_key_exists($key, $config)) {
            return $default;
        }

        $value = $config[$key];
        if (null !== $value && !is_int($value)) {
            throw InvalidTypeException::notInt($key, $value);
        }

        return $value;
    }

    /**
     * Read a float option; an integer is accepted.
     *
     * @param array<mixed> $config
     *
     * @throws InvalidTypeException If the option is neither null nor a number
     */
    private static function floatOption(array $config, string $key, float $default): ?float
    {
        if (!array_key_exists($key, $config)) {
            return $default;
        }

        $value = $config[$key];
        if (null === $value) {
            return null;
        }
        if (!is_float($value) && !is_int($value)) {
            throw InvalidTypeException::notFloat($key, $value);
        }

        return (float) $value;
    }

    /**
     * Read a boolean option.
     *
     * @param array<mixed> $config
     *
     * @throws InvalidTypeException If the option is neither null nor a boolean
     */
    private static function boolOption(array $config, string $key): ?bool
    {
        $value = $config[$key] ?? null;
        if (null !== $value && !is_bool($value)) {
            throw InvalidTypeException::notBool($key, $value);
        }

        return $value;
    }

    /**
     * Constrain dimension to valid range.
     *
     * @return ($value is null ? null : int)
     */
    private function constrainDimension(?int $value): ?int
    {
        return null === $value ? null : max(self::ABSOLUTE_MIN_DIMENSION, min($value, self::ABSOLUTE_MAX_DIMENSION));
    }

    /**
     * Constrain ratio to valid range.
     *
     * @return ($value is null ? null : float)
     */
    private function constrainRatio(?float $value): ?float
    {
        return null === $value ? null : max(self::ABSOLUTE_MIN_RATIO, min($value, self::ABSOLUTE_MAX_RATIO));
    }

    /**
     * Constrain quality to valid range.
     *
     * @return ($value is null ? null : int)
     */
    private function constrainQuality(?int $value): ?int
    {
        return null === $value ? null : max(self::ABSOLUTE_MIN_QUALITY, min($value, self::ABSOLUTE_MAX_QUALITY));
    }

    /**
     * Create default config: width and height from 100 to 2000 pixels, any ratio and quality.
     */
    public static function default(): self
    {
        return new self();
    }

    /**
     * Create safe config with reasonable constraints.
     *
     * Suitable for user-uploaded images on a public website.
     */
    public static function safe(): self
    {
        return new self([
            'minWidth' => 10,
            'maxWidth' => 8000,
            'minHeight' => 10,
            'maxHeight' => 8000,
            'maxSourcePixels' => 40_000_000,
            'minRatio' => 0.1,
            'maxRatio' => 2.0,
            'minQuality' => 50,
            'maxQuality' => 95,
            'defaultQuality' => 85,
        ]);
    }

    /**
     * Create strict config for high-security environments.
     */
    public static function strict(): self
    {
        return new self([
            'minWidth' => 100,
            'maxWidth' => 4000,
            'minHeight' => 100,
            'maxHeight' => 4000,
            'maxSourcePixels' => 25_000_000,
            'minRatio' => 0.5,
            'maxRatio' => 1.0,
            'minQuality' => 60,
            'maxQuality' => 90,
            'defaultQuality' => 80,
        ]);
    }

    /**
     * Create config optimized for thumbnails.
     */
    public static function thumbnail(): self
    {
        return new self([
            'maxWidth' => 500,
            'maxHeight' => 500,
            'minQuality' => 70,
            'maxQuality' => 85,
            'defaultQuality' => 75,
        ]);
    }

    /**
     * Create config optimized for web images.
     */
    public static function web(): self
    {
        return new self([
            'maxWidth' => 2000,
            'maxHeight' => 2000,
            'minQuality' => 70,
            'maxQuality' => 90,
            'defaultQuality' => 80,
        ]);
    }

    /**
     * Create config optimized for print quality.
     */
    public static function print(): self
    {
        return new self([
            'maxWidth' => 10000,
            'maxHeight' => 10000,
            'minQuality' => 85,
            'maxQuality' => 100,
            'defaultQuality' => 95,
        ]);
    }

    /**
     * Merge this config with another config.
     *
     * Values from $override take precedence.
     *
     * @param array{
     *     minWidth?: int|null,
     *     maxWidth?: int|null,
     *     minHeight?: int|null,
     *     maxHeight?: int|null,
     *     maxSourcePixels?: int|null,
     *     minRatio?: float|null,
     *     maxRatio?: float|null,
     *     minQuality?: int|null,
     *     maxQuality?: int|null,
     *     defaultQuality?: int,
     *     defaultInterlace?: bool
     * } $override Configuration to merge
     *
     * @return self New config with merged values
     *
     * @example
     * $base = ImageResizerConfig::safe();
     * $custom = $base->merge(['maxWidth' => 5000]);
     */
    public function merge(array $override): self
    {
        return new self(array_merge([
            'minWidth' => $this->minWidth,
            'maxWidth' => $this->maxWidth,
            'minHeight' => $this->minHeight,
            'maxHeight' => $this->maxHeight,
            'maxSourcePixels' => $this->maxSourcePixels,
            'minRatio' => $this->minRatio,
            'maxRatio' => $this->maxRatio,
            'minQuality' => $this->minQuality,
            'maxQuality' => $this->maxQuality,
            'defaultQuality' => $this->defaultQuality,
            'defaultInterlace' => $this->defaultInterlace,
        ], $override));
    }

    /**
     * Convert config to array.
     *
     * @return array{
     *     minWidth: int|null,
     *     maxWidth: int|null,
     *     minHeight: int|null,
     *     maxHeight: int|null,
     *     maxSourcePixels: int|null,
     *     minRatio: float|null,
     *     maxRatio: float|null,
     *     minQuality: int|null,
     *     maxQuality: int|null,
     *     defaultQuality: int,
     *     defaultInterlace: bool
     * }
     */
    public function toArray(): array
    {
        return [
            'minWidth' => $this->minWidth,
            'maxWidth' => $this->maxWidth,
            'minHeight' => $this->minHeight,
            'maxHeight' => $this->maxHeight,
            'maxSourcePixels' => $this->maxSourcePixels,
            'minRatio' => $this->minRatio,
            'maxRatio' => $this->maxRatio,
            'minQuality' => $this->minQuality,
            'maxQuality' => $this->maxQuality,
            'defaultQuality' => $this->defaultQuality,
            'defaultInterlace' => $this->defaultInterlace,
        ];
    }
}
