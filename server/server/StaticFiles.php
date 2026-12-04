<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use RapDv\Network\HttpStatus;
use RapDv\RapDvApp;
use RapDv\System\Paths;

/**
 * Serves files from client folders:
 * - /static/{clientFilesId}/client/... and /static/{clientFilesId}/submodules/rapdv/client/... - versioned files
 * - /client/... - files with a stable URL, e.g. icons
 */
final class StaticFiles {
  private const UNVERSIONED_PREFIX = "/client/";
  private const CACHE_FOREVER = "public, max-age=31536000, immutable";
  private const CACHE_REVALIDATE = "no-cache";
  private const CACHE_NONE = "no-store";

  private const MIME_TYPES = [
    "js" => "text/javascript; charset=utf-8",
    "mjs" => "text/javascript; charset=utf-8",
    "css" => "text/css; charset=utf-8",
    "json" => "application/json; charset=utf-8",
    "map" => "application/json; charset=utf-8",
    "svg" => "image/svg+xml",
    "png" => "image/png",
    "jpg" => "image/jpeg",
    "jpeg" => "image/jpeg",
    "gif" => "image/gif",
    "webp" => "image/webp",
    "ico" => "image/x-icon",
    "woff" => "font/woff",
    "woff2" => "font/woff2",
    "ttf" => "font/ttf",
    "txt" => "text/plain; charset=utf-8",
    "html" => "text/html; charset=utf-8",
    "pdf" => "application/pdf",
    "mp4" => "video/mp4",
    "webm" => "video/webm",
    "mp3" => "audio/mpeg"
  ];

  /**
   * Returns true if the request was for a static file
   */
  public function serve(Request $req, Response $res): bool {
    if ($req->method !== "GET" && $req->method !== "HEAD") {
      return false;
    }

    $path = rawurldecode($req->path);

    if (str_starts_with($path, ClientFiles::URL_PREFIX)) {
      $versionedPath = substr($path, strlen(ClientFiles::URL_PREFIX));
      $separatorPosition = strpos($versionedPath, "/");
      if ($separatorPosition === false) {
        return false;
      }
      $relativePath = substr($versionedPath, $separatorPosition + 1);
      $cacheControl = RapDvApp::isProduction() ? self::CACHE_FOREVER : self::CACHE_NONE;
      return $this->serveFile($req, $res, $relativePath, ClientFiles::getAllowedFolders(), $cacheControl);
    }

    if (str_starts_with($path, self::UNVERSIONED_PREFIX)) {
      $cacheControl = RapDvApp::isProduction() ? self::CACHE_REVALIDATE : self::CACHE_NONE;
      return $this->serveFile($req, $res, ltrim($path, "/"), [ClientFiles::APP_CLIENT_FOLDER], $cacheControl);
    }

    return false;
  }

  /**
   * @param string[] $allowedFolders
   */
  private function serveFile(Request $req, Response $res, string $relativePath, array $allowedFolders, string $cacheControl): bool {
    $filePath = $this->resolvePath($relativePath, $allowedFolders);
    $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));

    if ($filePath === null || !isset(self::MIME_TYPES[$extension])) {
      $res->status(HttpStatus::NOT_FOUND)->type("text")->send("Not Found");
      return true;
    }

    $modificationTime = (int) filemtime($filePath);
    $size = (int) filesize($filePath);
    $etag = "\"" . dechex($modificationTime) . "-" . dechex($size) . "\"";

    $res->header("Cache-Control", $cacheControl);
    $res->header("ETag", $etag);
    $res->header("Last-Modified", gmdate("D, d M Y H:i:s", $modificationTime) . " GMT");
    $res->header("X-Content-Type-Options", "nosniff");

    if (($req->get("if-none-match") ?? "") === $etag) {
      $res->status(HttpStatus::NOT_MODIFIED)->send("");
      return true;
    }

    $res->header("Content-Length", (string) $size);
    $res->sendFile($filePath, self::MIME_TYPES[$extension]);
    return true;
  }

  /**
   * Makes sure that only files inside allowed folders can be served
   *
   * @param string[] $allowedFolders
   */
  private function resolvePath(string $relativePath, array $allowedFolders): ?string {
    $hasForbiddenParts = str_contains($relativePath, "\0") || preg_match("#(^|/)\\.#", $relativePath) === 1;
    if ($hasForbiddenParts) {
      return null;
    }

    foreach ($allowedFolders as $folder) {
      $folderPrefix = $folder . "/";
      if (!str_starts_with($relativePath, $folderPrefix)) {
        continue;
      }

      $folderPath = realpath(Paths::project($folder));
      $filePath = realpath(Paths::project($relativePath));
      if ($folderPath === false || $filePath === false || !is_file($filePath)) {
        return null;
      }

      if (str_starts_with($filePath, $folderPath . DIRECTORY_SEPARATOR)) {
        return $filePath;
      }
    }

    return null;
  }
}
