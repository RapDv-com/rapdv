<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\System;

/**
 * Loads configuration from .env.example and .env files.
 * Values from .env override values from .env.example.
 * Variables set in the real environment have priority over both files.
 */
final class Env {
  /** @var array<string, string> */
  private static array $values = [];

  public static function load(): void {
    $fileValues = [
      ...self::parseFile(Paths::project(".env.example")),
      ...self::parseFile(Paths::project(".env"))
    ];

    self::$values = [];
    foreach ($fileValues as $name => $value) {
      $environmentValue = getenv($name);
      self::$values[$name] = $environmentValue !== false ? $environmentValue : $value;
    }
  }

  public static function get(string $name, ?string $defaultValue = null): ?string {
    if (array_key_exists($name, self::$values)) {
      return self::$values[$name];
    }
    $environmentValue = getenv($name);
    return $environmentValue !== false ? $environmentValue : $defaultValue;
  }

  public static function isTrue(string $name): bool {
    return self::get($name) === "true";
  }

  public static function set(string $name, string $value): void {
    self::$values[$name] = $value;
  }

  /**
   * @return array<string, string>
   */
  public static function parseFile(string $filePath): array {
    if (!is_file($filePath)) {
      return [];
    }

    $values = [];
    $lines = file($filePath, FILE_IGNORE_NEW_LINES) ?: [];
    foreach ($lines as $line) {
      $line = trim($line);
      if ($line === "" || str_starts_with($line, "#")) {
        continue;
      }

      if (str_starts_with($line, "export ")) {
        $line = trim(substr($line, strlen("export ")));
      }

      $separatorPosition = strpos($line, "=");
      if ($separatorPosition === false) {
        continue;
      }

      $name = trim(substr($line, 0, $separatorPosition));
      $value = trim(substr($line, $separatorPosition + 1));
      $values[$name] = self::parseValue($value);
    }

    return $values;
  }

  private static function parseValue(string $value): string {
    $firstCharacter = substr($value, 0, 1);
    if ($firstCharacter === "\"" || $firstCharacter === "'") {
      $closingPosition = strpos($value, $firstCharacter, 1);
      if ($closingPosition !== false) {
        $quotedValue = substr($value, 1, $closingPosition - 1);
        return $firstCharacter === "\"" ? str_replace(["\\n", "\\\""], ["\n", "\""], $quotedValue) : $quotedValue;
      }
    }

    $commentPosition = strpos($value, " #");
    if ($commentPosition !== false) {
      $value = trim(substr($value, 0, $commentPosition));
    }
    return $value;
  }
}
