<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Types;

final class Time {
  /** PHP date format, e.g. 05 Mar 2026 */
  public const DEFAULT_FORMAT = "d M Y";
  private const DEFAULT_NONE = "-";
  private const SECONDS_IN_MINUTE = 60;
  private const SECONDS_IN_HOUR = 3600;
  private const SECONDS_IN_DAY = 86400;
  private const SECONDS_IN_MONTH = 2592000;
  private const SECONDS_IN_YEAR = 31536000;

  public static function formatDate(?\DateTimeInterface $date, string $format = self::DEFAULT_FORMAT, string $defaultNone = self::DEFAULT_NONE): string {
    if ($date === null) {
      return $defaultNone;
    }
    return $date->format($format);
  }

  /**
   * Describes how long ago the date was, e.g. "5 minutes ago"
   */
  public static function since(?\DateTimeInterface $date, string $defaultNone = self::DEFAULT_NONE): string {
    if ($date === null) {
      return $defaultNone;
    }

    $seconds = max(0, time() - $date->getTimestamp());
    $units = [
      "year" => self::SECONDS_IN_YEAR,
      "month" => self::SECONDS_IN_MONTH,
      "day" => self::SECONDS_IN_DAY,
      "hour" => self::SECONDS_IN_HOUR,
      "minute" => self::SECONDS_IN_MINUTE
    ];

    foreach ($units as $unitName => $unitSeconds) {
      $count = intdiv($seconds, $unitSeconds);
      if ($count >= 1) {
        return $count . " " . $unitName . ($count === 1 ? "" : "s") . " ago";
      }
    }
    return "just now";
  }
}
