<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Files;

use RapDv\Database\File;
use RapDv\Network\HttpStatus;
use RapDv\Server\Response;

final class Files {
  public static function downloadFileById(string $fileId, Response $res): void {
    self::downloadFile(File::findById($fileId), $res);
  }

  public static function downloadFileByKey(string $key, Response $res): void {
    self::downloadFile(File::findByKey($key), $res);
  }

  public static function downloadFile(?File $file, Response $res): void {
    $data = $file?->loadData();
    if ($data === null) {
      $res->status(HttpStatus::NOT_FOUND)->send("Couldn't find file.");
      return;
    }

    $res->status(HttpStatus::OK)->header("Content-Type", (string) $file->mimetype)->send($data);
  }
}
