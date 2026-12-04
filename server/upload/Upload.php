<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Upload;

use RapDv\Server\FlashType;
use RapDv\Server\Request;
use RapDv\Server\UploadedFile;

/**
 * Reads files uploaded with a request, for routes with files upload enabled
 */
final class Upload {
  private const BYTES_IN_MB = 1048576;
  private const DEFAULT_ENCODING = "7bit";
  private const DEFAULT_MIME_TYPE = "application/octet-stream";

  public function __construct(private readonly int $maxFileSizeBytes, private readonly int $maxFiles) {
  }

  /**
   * Adds uploaded files to the request. Errors are added as flash messages and to $req->error.
   *
   * @param array<string, mixed> $filesData Usually $_FILES
   */
  public function readFiles(Request $req, array $filesData): void {
    $files = [];
    $error = null;

    foreach ($filesData as $fieldName => $fieldData) {
      foreach (self::normalizeField((string) $fieldName, $fieldData) as $entry) {
        if ($entry["error"] === UPLOAD_ERR_NO_FILE) {
          continue;
        }

        $isTooBig = $entry["error"] === UPLOAD_ERR_INI_SIZE || $entry["error"] === UPLOAD_ERR_FORM_SIZE || $entry["size"] > $this->maxFileSizeBytes;
        if ($isTooBig) {
          $error = "Uploaded file is too big. It can be maximum " . round($this->maxFileSizeBytes / self::BYTES_IN_MB, 2) . "Mb";
          continue;
        }
        if ($entry["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($entry["tmp_name"])) {
          $error = "Couldn't upload file: " . $entry["name"];
          continue;
        }

        $files[] = new UploadedFile(
          $entry["fieldName"],
          basename($entry["name"]),
          self::DEFAULT_ENCODING,
          mime_content_type($entry["tmp_name"]) ?: self::DEFAULT_MIME_TYPE,
          dirname($entry["tmp_name"]),
          basename($entry["tmp_name"]),
          $entry["tmp_name"],
          $entry["size"]
        );
      }
    }

    if (count($files) > $this->maxFiles) {
      $error = "Too many files. You can upload maximum " . $this->maxFiles . " files.";
      $files = [];
    }

    $req->files = $files;
    if ($error !== null) {
      $req->error = $error;
      $req->flash(FlashType::Errors, $error);
    }
  }

  /**
   * Converts the $_FILES structure to a flat list, also for fields like "photos[]"
   *
   * @return array<int, array{fieldName: string, name: string, tmp_name: string, error: int, size: int}>
   */
  private static function normalizeField(string $fieldName, mixed $fieldData): array {
    if (!is_array($fieldData) || !isset($fieldData["name"])) {
      return [];
    }

    if (!is_array($fieldData["name"])) {
      return [[
        "fieldName" => $fieldName,
        "name" => (string) $fieldData["name"],
        "tmp_name" => (string) ($fieldData["tmp_name"] ?? ""),
        "error" => (int) ($fieldData["error"] ?? UPLOAD_ERR_NO_FILE),
        "size" => (int) ($fieldData["size"] ?? 0)
      ]];
    }

    $entries = [];
    foreach (array_keys($fieldData["name"]) as $index) {
      $entries = [...$entries, ...self::normalizeField($fieldName, [
        "name" => $fieldData["name"][$index],
        "tmp_name" => $fieldData["tmp_name"][$index] ?? "",
        "error" => $fieldData["error"][$index] ?? UPLOAD_ERR_NO_FILE,
        "size" => $fieldData["size"][$index] ?? 0
      ])];
    }
    return $entries;
  }
}
