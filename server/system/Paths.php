<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\System;

final class Paths {
  private static string $projectRoot = "";
  private static string $frameworkRoot = "";

  public static function init(string $projectRoot, string $frameworkRoot): void {
    self::$projectRoot = rtrim($projectRoot, DIRECTORY_SEPARATOR);
    self::$frameworkRoot = rtrim($frameworkRoot, DIRECTORY_SEPARATOR);
  }

  public static function project(string $relativePath = ""): string {
    return self::join(self::$projectRoot, $relativePath);
  }

  public static function framework(string $relativePath = ""): string {
    return self::join(self::$frameworkRoot, $relativePath);
  }

  /**
   * Folder for files that can be removed at any time, e.g. generated icons
   */
  public static function temp(string $relativePath = ""): string {
    $folder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "rapdv-" . substr(md5(self::$projectRoot), 0, 12);
    if (!is_dir($folder)) {
      @mkdir($folder, 0700, true);
    }
    return self::join($folder, $relativePath);
  }

  private static function join(string $root, string $relativePath): string {
    if ($relativePath === "") {
      return $root;
    }
    return $root . DIRECTORY_SEPARATOR . ltrim($relativePath, "/" . DIRECTORY_SEPARATOR);
  }
}
