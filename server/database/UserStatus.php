<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

final class UserStatus {
  public const Live = "Live";
  public const Banned = "Banned";

  /**
   * @return string[]
   */
  public static function getAll(): array {
    return [self::Live, self::Banned];
  }

  public static function isValid(?string $status): bool {
    return in_array($status, self::getAll(), true);
  }
}
