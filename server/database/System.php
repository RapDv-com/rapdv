<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

/**
 * Information about the app setup
 *
 * @property ?bool $isSetupFinished
 */
class System extends RapDvBaseEntity {
  protected $table = "systems";

  protected $casts = [
    "isSetupFinished" => "boolean"
  ];

  private static ?System $system = null;

  /**
   * Returns the system entry, and creates it if it doesn't exist
   */
  public static function getSystem(): self {
    if (self::$system === null) {
      self::$system = self::query()->oldest(self::CREATED_AT)->first() ?? self::query()->create(["isSetupFinished" => false]);
    }
    return self::$system;
  }

  public static function clearCache(): void {
    self::$system = null;
  }
}
