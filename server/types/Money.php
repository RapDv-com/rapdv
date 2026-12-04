<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Types;

/**
 * Money is stored as integers (cents), to avoid rounding errors
 */
final class Money {
  private const CENTS_IN_UNIT = 100;

  public static function toSafe(mixed $value): int {
    if (!is_numeric($value)) {
      return 0;
    }
    return (int) round((float) $value * self::CENTS_IN_UNIT);
  }

  public static function toReadable(mixed $safeValue, float $defaultValue = 0): float {
    if (!is_numeric($safeValue) || (float) $safeValue == 0) {
      return $defaultValue;
    }
    return (float) $safeValue / self::CENTS_IN_UNIT;
  }
}
