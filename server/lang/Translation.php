<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Lang;

/**
 * Translations stored in a CSV file. The first row has language codes, the "en" column contains keys.
 */
final class Translation {
  private const DEFAULT_LANG_CODE = "en";

  /** @var array<string, array<array<string, string>>> */
  private static array $cache = [];

  /** @var array<array<string, string>> */
  private array $records;
  private string $langCode;

  public function __construct(?string $langCode, string $csvPath) {
    $this->langCode = $langCode !== null && $langCode !== "" ? $langCode : self::DEFAULT_LANG_CODE;
    $this->records = self::$cache[$csvPath] ??= self::readCsv($csvPath);
  }

  public function get(string $key): string {
    if (trim($key) === "") {
      return "";
    }

    foreach ($this->records as $record) {
      if (($record[self::DEFAULT_LANG_CODE] ?? null) === $key) {
        $translation = $record[$this->langCode] ?? "";
        return $translation !== "" ? $translation : $key;
      }
    }
    return $key;
  }

  /**
   * @return array<array<string, string>>
   */
  private static function readCsv(string $csvPath): array {
    $handle = fopen($csvPath, "r");
    if ($handle === false) {
      throw new \RuntimeException("Couldn't read translations: " . $csvPath);
    }

    $records = [];
    $columns = fgetcsv($handle, 0, ",", "\"", "");
    while ($columns !== false && ($row = fgetcsv($handle, 0, ",", "\"", "")) !== false) {
      if ($row === [null] || count($row) !== count($columns)) {
        continue;
      }
      $records[] = array_combine($columns, $row);
    }
    fclose($handle);
    return $records;
  }
}
