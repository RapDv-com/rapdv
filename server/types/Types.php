<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Types;

final class Types {
  public static function isNumeric(mixed $variable): bool {
    return is_numeric($variable) && is_finite((float) $variable);
  }

  public static function isString(mixed $variable): bool {
    return is_string($variable) && $variable !== "";
  }

  public static function isBoolean(mixed $variable): bool {
    return is_bool($variable);
  }

  public static function isTextDefined(mixed $text): bool {
    return $text !== null && trim((string) $text) !== "";
  }

  public static function parseInt(mixed $value, int $defaultValue): int {
    if (is_int($value)) {
      return $value;
    }
    if (is_string($value) && preg_match("/^\s*([+-]?\d+)/", $value, $matches) === 1) {
      return (int) $matches[1];
    }
    if (is_float($value) && is_finite($value)) {
      return (int) $value;
    }
    return $defaultValue;
  }

  public static function isValidEmail(?string $email): bool {
    if (!self::isTextDefined($email)) {
      return false;
    }
    return preg_match("/^[^\s@]+@[^\s@]+\.[^\s@]+$/", (string) $email) === 1;
  }
}
