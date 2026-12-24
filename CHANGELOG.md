# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed
- `declare(strict_types=1)` in the ten files of `src` which did not have it. No change of behavior: none of them relied on an implicit scalar conversion.
- Security: `SECURITY.md` (2.x supported, private reporting through GitHub), Dependabot updates for the Composer
  dependencies and the GitHub Actions, and a `composer audit` step in CI. The actions are pinned to commit hashes, with
  `actions/checkout` 7 instead of 4.

## [2.2.1] - 2026-12-13

### Fixed
- The `InvalidTypeException` thrown for an interlace option which is not a boolean said "interlace must be a integer": it now says "interlace must be a boolean"

### Changed
- Fix the last PHPStan errors and remove `phpstan-baseline.neon`: `ImageResizer::setTransformation()` and `setOption()` store each value under a fixed key, with an `assert()` telling PHPStan the type the validator has checked
- `ValidatorFactory::create()` throws an `InvalidArgumentException` for an unknown validator name, instead of an `UnhandledMatchError`
- Tests: `testSetOptionScaleMode` uses a valid scale mode

## [2.2.0] - 2026-12-13

### Added
- `ImageResizerConfig` triggers an `E_USER_WARNING` for each unknown option, such as a misspelled one, which was silently ignored (e.g. "Unknown ImageResizerConfig option 'maxWidht', ignored. Did you mean 'maxWidth'?"). The option is still ignored: a future major version may throw an exception instead.

### Changed
- README: the ratio range of the `thumbnail()`, `web()` and `print()` profiles is 0.01-10.0, not "-"
- Tests: namespace `Guillaumetissier\ImageResizer\Tests\DimensionCalculator` in `FixedWidthCalculatorTest` and `ProportionalDimensionsCalculatorTest`, `declare(strict_types=1)` in the three factory tests

## [2.1.2] - 2026-12-13

### Fixed
- Saving a PNG with a quality of 5 or lower (allowed by `default()`, whose quality range is 0-100) gave a compression level of 10, while GD accepts 0 to 9: PHP 8.5 threw a `ValueError`, PHP 8.1 wrote an unreadable file without any error. The level is now kept between 0 and 9.

## [2.1.1] - 2026-12-13

### Fixed
- A `null` minimum or maximum in `ImageResizerConfig` (e.g. `'maxWidth' => null`, or `merge(['maxWidth' => null])`) was replaced by the default value, so a limit could not be removed: it now removes that limit, and only the absolute limits of the library apply (1 to 50000 pixels, ratio 0.01 to 10.0, quality 0 to 100). A `null` `defaultQuality` or `defaultInterlace` still takes the default value.
- An `ImageResizerConfig` option of the wrong type (e.g. `'maxWidth' => '4000'` or `'defaultInterlace' => 'yes'`) threw a PHP `TypeError`: it now throws an `InvalidTypeException` naming the option. An integer is still accepted for a ratio.
- The docblock of `ImageResizerConfig::default()` said "no constraints": it limits the width and height to 100-2000 pixels, as the README says.

### Added
- The absolute limits of `ImageResizerConfig` are public constants (`ABSOLUTE_MIN_DIMENSION`, `ABSOLUTE_MAX_DIMENSION`, `ABSOLUTE_MIN_RATIO`, `ABSOLUTE_MAX_RATIO`, `ABSOLUTE_MIN_QUALITY`, `ABSOLUTE_MAX_QUALITY`)

## [2.1.0] - 2026-12-13

### ⚠️ Stricter validation
`resize()` now checks the computed dimensions and the size of the source image. Some calls that produced an image before now throw an `InvalidRangeException`: those whose resized image is out of the width or height limits of the configuration, and, with the `safe()` and `strict()` profiles, those whose source image exceeds 40 or 25 megapixels.

### Added
- `maxSourcePixels` configuration option: maximum number of pixels (width x height) of a source image, `null` (default) for no limit. `resize()` refuses a larger source before loading it, which protects against decompression bombs (a small file with huge dimensions exhausting the memory). `safe()` sets it to 40 000 000 and `strict()` to 25 000 000.
- `SourceDimensionsValidator`, `ImageDimensions::getPixels()` and `InvalidRangeException::belowMinimum()`
- GitHub Actions workflow running PHPUnit on PHP 8.1 to 8.5 (plus the lowest dependencies on PHP 8.1), PHPStan and PHP CS Fixer in check mode
- PHPStan at level max on `src` and `tests` (`composer phpstan`), with `phpstan-baseline.neon` holding the errors whose fix would change the behavior

### Fixed
- A computed dimension rounded to 0 (e.g. a fixed width of 100 on a 4000x10 image) made GD throw a `ValueError`: computed dimensions are now at least 1 pixel, and `ImageDimensions` refuses dimensions lower than 1 with an `InvalidRangeException`.
- When GD cannot create the scaled image, a `CannotCreateImageException` is thrown instead of a `TypeError`.
- The dimensions computed by the fixed width, fixed height and proportional modes were not checked against the limits of the configuration (e.g. a fixed height of 100 on a 4000x10 image gave a 40000x100 image with `safe()`, whose maximum width is 8000): they are now validated like the values you set.
- A source image with huge dimensions (e.g. a 640 KB PNG of 15000x15000 pixels) could exhaust the memory with a fatal error, which cannot be caught: see `maxSourcePixels`.

### Changed
- Fix the PHPStan errors which do not change the behavior: precise PHPDoc types (option `mode` is an `int`), typed getters in `EnumKeyedArray` and `AbstractImageResizer`, removal of the unused private method `ImageResizer::validateDirectory()`, typed mocks and data providers in the tests

## [2.0.2] - 2026-12-13

### Fixed
- PNG transparency is kept when resizing: the alpha channel was dropped on save, so transparent pixels became opaque black. Palette PNGs with a transparent color are now converted to true color before scaling.
- GIF transparency is kept when resizing: the transparent color was lost by the scaling. A transparent GIF is now scaled palette to palette with nearest neighbour interpolation (the `mode` option does not apply to it), so that every pixel keeps either its color or its transparency.

## [2.0.1] - 2026-02-01

### Fixed
- README examples: add the missing `setResizeType()` / `setType()` calls, since the default resize type is proportional and needs `setRatio`
- README: describe the dimension calculators in the Architecture section
- Remove a stale reference to the non-existent `MissingTransformationException` in `DimensionCalculatorFactory`

## [2.0.0] - 2026-01-31

### ⚠️ BREAKING CHANGES

#### Constructor is now private
The `ImageResizer` constructor is now private. You **must** use the factory method `ImageResizer::create()` to instantiate the class.

**Migration:**
```php
// ❌ No longer possible
$resizer = new ImageResizer(...);

// ✅ Use the factory method instead
$resizer = ImageResizer::create();

// ✅ With custom configuration
$resizer = ImageResizer::create(ImageResizerConfig::safe());
```

**Rationale:** This change ensures consistent initialization and allows internal implementation changes without breaking the public API.

### Added
- **New**: `ImageResizerConfig` class for configurable validation constraints
  - Customize min/max values for width, height, ratio, and quality
  - Set default quality and interlace behavior
- **New**: Pre-configured profiles for common use cases:
  - `ImageResizerConfig::default()` - Standard configuration
  - `ImageResizerConfig::safe()` - For public websites with user uploads
  - `ImageResizerConfig::strict()` - For high-security environments
  - `ImageResizerConfig::thumbnail()` - Optimized for thumbnails
  - `ImageResizerConfig::web()` - Optimized for web images
  - `ImageResizerConfig::print()` - Optimized for print quality
- **New**: `ValidatorFactory` and `ValidatorFactoryInterface` for better dependency injection
- **New**: Specific validators for improved separation of concerns:
  - `WidthValidator` - Validates width transformations
  - `HeightValidator` - Validates height transformations
  - `InterlaceValidator` - Validates interlace option
  - `ScaleModeValidator` - Validates scale mode option
  - `TargetDirValidator` - Validates target directory
- **New**: Exception helper methods:
  - `InvalidRangeException::outOfSet()` - For set validation errors
  - `InvalidTypeException::notImageDimensions()` - For type checking
- **New**: Optional configuration parameter in factory method:
  - `ImageResizer::create(?ImageResizerConfig $config = null)`

### Changed
- **Constructor is now private** - use `ImageResizer::create()` instead
- Validators refactored from static methods to instance-based (internal improvement)
- Properties `$transformations` and `$options` visibility changed from `protected` to `private`
- Improved validation error messages for better debugging
- PHPDoc updated across all public methods
- `ImageResizerFactory::create()` now receives `ImageResizerConfig` parameter

### Removed
- Public constructor (use factory method instead)
- Private helper methods `validateBoolean()` and `validateDirectory()` (replaced by dedicated validators)

### Fixed
- Improved validation consistency across the library
- Better error context in exception messages
- Proper validation of target directories

---

## Usage Guide

### Basic Usage

```php
use Guillaumetissier\ImageResizer\ImageResizer;
use Guillaumetissier\ImageResizer\Constants\Transformations;
use Guillaumetissier\ImageResizer\Constants\Options;

// Create resizer instance
$resizer = ImageResizer::create();

// Set transformations
$resizer
    ->setTransformation(Transformations::SET_WIDTH, 1920)
    ->setTransformation(Transformations::SET_HEIGHT, 1080)
    ->setOption(Options::QUALITY, 85)
    ->setOption(Options::INTERLACE, true);

// Resize image
$resizer->resize('source.jpg', 'output.jpg');
```

### Using Pre-configured Profiles

```php
// Safe configuration for public websites (max 8000x8000, quality 50-95)
$resizer = ImageResizer::create(ImageResizerConfig::safe());

// Strict configuration for secure environments (max 4000x4000, quality 60-90)
$resizer = ImageResizer::create(ImageResizerConfig::strict());

// Thumbnail configuration (max 500x500, quality 70-85)
$resizer = ImageResizer::create(ImageResizerConfig::thumbnail());

// Web configuration (max 2000x2000, quality 70-90)
$resizer = ImageResizer::create(ImageResizerConfig::web());

// Print configuration (max 10000x10000, quality 85-100)
$resizer = ImageResizer::create(ImageResizerConfig::print());
```

### Custom Configuration

```php
use Guillaumetissier\ImageResizer\ImageResizerConfig;

$config = new ImageResizerConfig([
    'minWidth' => 100,
    'maxWidth' => 3000,
    'minHeight' => 100,
    'maxHeight' => 3000,
    'minRatio' => 0.5,
    'maxRatio' => 2.0,
    'minQuality' => 60,
    'maxQuality' => 95,
    'defaultQuality' => 85,
    'defaultInterlace' => true,
]);

$resizer = ImageResizer::create($config);
```

### Method Chaining

```php
ImageResizer::create(ImageResizerConfig::web())
    ->setTransformation(Transformations::SET_WIDTH, 1920)
    ->setOption(Options::QUALITY, 90)
    ->setOption(Options::INTERLACE, true)
    ->resize('input.jpg', 'output.jpg');
```

### Multiple Transformations

```php
$resizer = ImageResizer::create()
    ->setTransformations([
        Transformations::SET_WIDTH => 1920,
        Transformations::SET_HEIGHT => 1080,
    ])
    ->setOptions([
        Options::QUALITY => 85,
        Options::INTERLACE => true,
    ]);

$resizer->resize('source.jpg', 'output.jpg');
```

---

## Configuration Options

### ImageResizerConfig Parameters

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `minWidth` | `?int` | `100` | Minimum allowed width in pixels |
| `maxWidth` | `?int` | `2000` | Maximum allowed width in pixels |
| `minHeight` | `?int` | `100` | Minimum allowed height in pixels |
| `maxHeight` | `?int` | `2000` | Maximum allowed height in pixels |
| `minRatio` | `?float` | `0.01` | Minimum aspect ratio |
| `maxRatio` | `?float` | `10.0` | Maximum aspect ratio |
| `minQuality` | `?int` | `0` | Minimum JPEG quality (0-100) |
| `maxQuality` | `?int` | `100` | Maximum JPEG quality (0-100) |
| `defaultQuality` | `int` | `80` | Default quality if not specified |
| `defaultInterlace` | `bool` | `false` | Default interlace mode |

### Pre-configured Profiles

| Profile | Use Case | Width | Height | Quality | Ratio |
|---------|----------|-------|--------|---------|-------|
| `default()` | Standard usage | 100-2000 | 100-2000 | 0-100 | 0.01-10.0 |
| `safe()` | Public websites | 10-8000 | 10-8000 | 50-95 | 0.1-2.0 |
| `strict()` | Secure environments | 100-4000 | 100-4000 | 60-90 | 0.5-1.0 |
| `thumbnail()` | Thumbnails | ≤500 | ≤500 | 70-85 | - |
| `web()` | Web images | ≤2000 | ≤2000 | 70-90 | - |
| `print()` | Print quality | ≤10000 | ≤10000 | 85-100 | - |

---

## Migration from v1.x

### No changes needed if using factory method

If your code already uses `ImageResizer::create()`, no changes are required:

```php
// This works in both v1.x and v2.0
$resizer = ImageResizer::create();
$resizer->resize('input.jpg', 'output.jpg');
```

### Direct instantiation no longer supported

If you were instantiating with `new` (unlikely), you must update:

```php
// ❌ v1.x - no longer works
$resizer = new ImageResizer(
    $dimensionsReader,
    $calculatorFactory,
    $imageResizerFactory
);

// ✅ v2.0 - use factory method
$resizer = ImageResizer::create();

// ✅ v2.0 - with custom config
$resizer = ImageResizer::create(ImageResizerConfig::strict());
```

[Your license here]

## [1.1.1] - 2026-01-30

### Fixed
- Add missing image type validation in DimensionsReader
- Prevent processing of unsupported image formats

### Added
- InvalidImageTypeException for clearer error messages when using unsupported formats

## [1.1.0] - 2026-01-30

### Added

#### Validators
- **DimensionValidator**: Validates image dimensions (width/height) are integers within range 10-2000px
- **QualityValidator**: Validates JPEG quality is an integer between 0-100
- **RatioValidator**: Validates scaling ratio is numeric and within range 0.01-2.0
- **SourceFileValidator**: Validates source file exists, is readable, and has supported format (jpg, jpeg, png, gif)
- **TargetDirValidator**: Validates target directory exists and is writable

#### Exceptions
- **InvalidTypeException**: Thrown when parameter has wrong type (e.g., string instead of int)
- **InvalidRangeException**: Thrown when numeric parameter is outside acceptable range
- **InvalidPathException**: Thrown when file/directory path is invalid or has wrong permissions

#### Utilities
- **EnumKeyedArray**: Wrapper class for arrays using BackedEnum values as keys, eliminating need for `->value` everywhere
- **ValidatorInterface**: Common interface implemented by all validators

#### Constants
- **Quality**: Enum defining quality constants (MIN=0, MAX=100)
- **SupportedExtension**: Enum listing supported image formats

### Changed
- **ImageResizer**: Added comprehensive parameter validation for all transformations and options
    - Validates dimension parameters (width, height) are positive integers within limits
    - Validates ratio parameter is numeric and within acceptable range
    - Validates quality parameter is integer between 0-100
    - Validates source file exists, is readable, and has supported format
    - Validates target directory exists and is writable
- Improved error messages with specific details about validation failures
- All validation happens early before any image processing begins

### Security
- Added path validation to prevent directory traversal attacks
- Added file permission checks to ensure safe file operations
- Added format validation to prevent processing of unsupported file types

## [1.0.0] - 2026-01-15

### Added
- Initial release
- Image resizing with multiple modes (proportional, fixed width, fixed height, exact)
- Support for JPEG, PNG, GIF formats
- Quality and interlace options for output images
- Fluent interface for easy configuration

[1.1.0]: https://github.com/guillaumetissier/image-resizer/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/guillaumetissier/image-resizer/releases/tag/v1.0.0