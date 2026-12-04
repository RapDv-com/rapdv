<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\System;

/**
 * Writes messages to the server console (terminal in development, error log in production)
 */
final class Console {
  public static function info(string $message): void {
    self::write("INFO", $message);
  }

  public static function warn(string $message): void {
    self::write("WARN", $message);
  }

  public static function error(string $message): void {
    self::write("ERROR", $message);
  }

  private static function write(string $level, string $message): void {
    if (PHP_SAPI === "cli") {
      $stream = $level === "INFO" ? STDOUT : STDERR;
      fwrite($stream, $message . PHP_EOL);
      return;
    }
    error_log("[" . $level . "] " . $message);
  }
}
