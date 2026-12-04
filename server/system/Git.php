<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\System;

final class Git {
  private const HEAD_REF_PREFIX = "ref: ";
  private const GIT_DIR_PREFIX = "gitdir: ";

  /**
   * Reads the current commit hash directly from the .git folder, without starting a process.
   */
  public static function getCurrentCommitNumber(?string $defaultValue = null): ?string {
    try {
      $gitFolder = self::findGitFolder(Paths::project());
      if ($gitFolder === null) {
        return self::getCommitNumberFromCommand() ?? $defaultValue;
      }

      $head = trim((string) @file_get_contents($gitFolder . "/HEAD"));
      if (!str_starts_with($head, self::HEAD_REF_PREFIX)) {
        return $head !== "" ? $head : $defaultValue;
      }

      $reference = trim(substr($head, strlen(self::HEAD_REF_PREFIX)));
      $commonFolder = self::getCommonFolder($gitFolder);
      foreach ([$gitFolder, $commonFolder] as $folder) {
        $referenceFile = $folder . "/" . $reference;
        if (is_file($referenceFile)) {
          return trim((string) file_get_contents($referenceFile));
        }
      }

      return self::findPackedReference($commonFolder, $reference) ?? self::getCommitNumberFromCommand() ?? $defaultValue;
    } catch (\Throwable $error) {
      Console::error("Couldn't get commit number. " . $error->getMessage());
      return $defaultValue;
    }
  }

  private static function findGitFolder(string $projectRoot): ?string {
    $gitPath = $projectRoot . "/.git";
    if (is_dir($gitPath)) {
      return $gitPath;
    }

    if (is_file($gitPath)) {
      $content = trim((string) file_get_contents($gitPath));
      if (str_starts_with($content, self::GIT_DIR_PREFIX)) {
        $gitFolder = trim(substr($content, strlen(self::GIT_DIR_PREFIX)));
        $isAbsolutePath = str_starts_with($gitFolder, "/") || preg_match("/^[A-Za-z]:/", $gitFolder) === 1;
        return $isAbsolutePath ? $gitFolder : $projectRoot . "/" . $gitFolder;
      }
    }

    return null;
  }

  private static function getCommonFolder(string $gitFolder): string {
    $commonDirFile = $gitFolder . "/commondir";
    if (!is_file($commonDirFile)) {
      return $gitFolder;
    }
    $commonFolder = trim((string) file_get_contents($commonDirFile));
    return str_starts_with($commonFolder, "/") ? $commonFolder : $gitFolder . "/" . $commonFolder;
  }

  private static function findPackedReference(string $gitFolder, string $reference): ?string {
    $packedReferencesFile = $gitFolder . "/packed-refs";
    if (!is_file($packedReferencesFile)) {
      return null;
    }

    foreach (file($packedReferencesFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
      $parts = explode(" ", trim($line));
      if (count($parts) === 2 && $parts[1] === $reference) {
        return $parts[0];
      }
    }
    return null;
  }

  private static function getCommitNumberFromCommand(): ?string {
    if (!function_exists("shell_exec")) {
      return null;
    }
    $output = @shell_exec("git -C " . escapeshellarg(Paths::project()) . " rev-parse HEAD 2>/dev/null");
    $commitNumber = is_string($output) ? trim($output) : "";
    return $commitNumber !== "" ? $commitNumber : null;
  }
}
