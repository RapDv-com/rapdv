<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use RapDv\RapDvApp;
use RapDv\System\Env;
use RapDv\System\Git;
use RapDv\System\Paths;

/**
 * Client files (JavaScript, CSS, fonts) are served from versioned URLs: /static/{clientFilesId}/client/App.js
 * The version is a part of the path, so relative imports between JavaScript modules and CSS files keep it too.
 *
 * In development, the ID changes on every page load, so you only need to refresh the page to see changes.
 * In production, the ID is the current git commit, so browsers cache files until a new commit is deployed.
 */
final class ClientFiles {
  public const URL_PREFIX = "/static/";
  public const APP_CLIENT_FOLDER = "client";
  private const COMMIT_ID_LENGTH = 12;
  private const FALLBACK_ID_LENGTH = 12;

  private static ?string $productionId = null;

  public static function getId(): string {
    if (!RapDvApp::isProduction()) {
      return (string) (int) (microtime(true) * 1000);
    }

    if (self::$productionId === null) {
      self::$productionId = self::getProductionId();
    }
    return self::$productionId;
  }

  /**
   * Builds a URL for a file, relative to the project folder, e.g. url("client/App.js", $clientFilesId)
   */
  public static function url(string $path, string $clientFilesId): string {
    return self::URL_PREFIX . rawurlencode($clientFilesId) . "/" . ltrim($path, "/");
  }

  /**
   * Folders that can be served, relative to the project folder
   *
   * @return string[]
   */
  public static function getAllowedFolders(): array {
    return [self::APP_CLIENT_FOLDER, self::getFrameworkClientFolder()];
  }

  public static function getFrameworkClientFolder(): string {
    $projectRoot = rtrim(str_replace("\\", "/", Paths::project()), "/") . "/";
    $frameworkClient = str_replace("\\", "/", Paths::framework("client"));
    return str_starts_with($frameworkClient, $projectRoot) ? substr($frameworkClient, strlen($projectRoot)) : "submodules/rapdv/client";
  }

  private static function getProductionId(): string {
    $configuredId = Env::get("CLIENT_FILES_ID");
    if ($configuredId !== null && trim($configuredId) !== "") {
      return trim($configuredId);
    }

    $commitNumber = Git::getCurrentCommitNumber();
    if ($commitNumber !== null && $commitNumber !== "") {
      return substr($commitNumber, 0, self::COMMIT_ID_LENGTH);
    }

    return self::getIdFromFilesModificationTime();
  }

  /**
   * Used when the app isn't deployed from a git repository
   */
  private static function getIdFromFilesModificationTime(): string {
    $latestModificationTime = 0;
    foreach (self::getAllowedFolders() as $folder) {
      $folderPath = Paths::project($folder);
      if (!is_dir($folderPath)) {
        continue;
      }
      $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folderPath, \FilesystemIterator::SKIP_DOTS));
      foreach ($files as $file) {
        $latestModificationTime = max($latestModificationTime, $file->getMTime());
      }
    }
    return substr(md5((string) $latestModificationTime), 0, self::FALLBACK_ID_LENGTH);
  }
}
