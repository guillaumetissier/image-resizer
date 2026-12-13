<?php

declare(strict_types=1);

namespace Guillaumetissier\ImageResizer\Constants;

use Guillaumetissier\ImageResizer\Exceptions\InvalidTypeException;
use Guillaumetissier\ImageResizer\Exceptions\MissingKeyException;

final class EnumKeyedArray
{
    /**
     * @param array<int|string, mixed> $array
     */
    public function __construct(private readonly array $array)
    {
    }

    public function value(\BackedEnum $key): mixed
    {
        return $this->array[$key->value] ?? null;
    }

    /**
     * Check if key exists in array.
     */
    public function keyExists(\BackedEnum $key): bool
    {
        return array_key_exists($key->value, $this->array);
    }

    /**
     * Validate that the key exists.
     *
     * @throws MissingKeyException
     */
    public function validateKeyExistence(\BackedEnum $key): self
    {
        if (!$this->keyExists($key)) {
            throw MissingKeyException::missingKey($key);
        }

        return $this;
    }

    /**
     * Validate type of value in array.
     *
     * @throws InvalidTypeException
     */
    public function validateValueType(\BackedEnum $key, string $expectedType, bool $nullable = false): self
    {
        $value = $this->value($key);

        if (null === $value && $nullable) {
            return $this;
        }

        if ('int' === $expectedType && !is_int($value)) {
            throw InvalidTypeException::notInt((string) $key->value, $value);
        }

        if ('float' === $expectedType && !is_float($value) && !is_int($value)) {
            throw InvalidTypeException::notFloat((string) $key->value, $value);
        }

        return $this;
    }

    /**
     * Get the value of a key which must exist and hold an integer.
     *
     * @throws MissingKeyException
     * @throws InvalidTypeException
     */
    public function intValue(\BackedEnum $key): int
    {
        $value = $this->validateKeyExistence($key)->value($key);

        if (!is_int($value)) {
            throw InvalidTypeException::notInt((string) $key->value, $value);
        }

        return $value;
    }

    /**
     * Get the value of a key which must exist and hold a float or an integer, as a float.
     *
     * @throws MissingKeyException
     * @throws InvalidTypeException
     */
    public function floatValue(\BackedEnum $key): float
    {
        $value = $this->validateKeyExistence($key)->value($key);

        if (!is_float($value) && !is_int($value)) {
            throw InvalidTypeException::notFloat((string) $key->value, $value);
        }

        return (float) $value;
    }
}
