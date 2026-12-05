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
    $terminalStream = self::openTerminalStream($level);
    if ($terminalStream !== null) {
      fwrite($terminalStream, $message . PHP_EOL);
      fclose($terminalStream);
      return;
    }
    error_log("[" . $level . "] " . $message);
  }

  /**
   * php:// streams are used because STDOUT/STDERR constants exist only in the "cli" SAPI,
   * and the dev server "php -S" runs as "cli-server". Null means no terminal, e.g. under php-fpm.
   *
   * @return resource|null
   */
  private static function openTerminalStream(string $level) {
    if (PHP_SAPI !== "cli" && PHP_SAPI !== "cli-server") {
      return null;
    }
    $stream = fopen($level === "INFO" ? "php://stdout" : "php://stderr", "w");
    return $stream === false ? null : $stream;
  }
}
