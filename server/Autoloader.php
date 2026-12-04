<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv;

/**
 * Loads classes from the framework (namespace RapDv) and from the application (namespace App).
 * Namespace segments map to lowercase folders, e.g. RapDv\Database\Connectors\ConnectMariaDb
 * is loaded from server/database/connectors/ConnectMariaDb.php
 */
final class Autoloader {
  private const FRAMEWORK_NAMESPACE = "RapDv\\";
  private const APP_NAMESPACE = "App\\";

  /** @var array<string, string> */
  private static array $namespaceFolders = [];

  public static function register(string $projectRoot): void {
    self::$namespaceFolders = [
      self::FRAMEWORK_NAMESPACE => __DIR__,
      self::APP_NAMESPACE => $projectRoot . DIRECTORY_SEPARATOR . "server"
    ];
    spl_autoload_register([self::class, "loadClass"]);
  }

  public static function loadClass(string $className): void {
    foreach (self::$namespaceFolders as $namespace => $folder) {
      if (!str_starts_with($className, $namespace)) {
        continue;
      }

      $relativeName = substr($className, strlen($namespace));
      $segments = explode("\\", $relativeName);
      $fileName = array_pop($segments) . ".php";
      $folders = array_map("strtolower", $segments);
      $filePath = implode(DIRECTORY_SEPARATOR, [$folder, ...$folders, $fileName]);

      if (is_file($filePath)) {
        require_once $filePath;
      }
      return;
    }
  }
}
