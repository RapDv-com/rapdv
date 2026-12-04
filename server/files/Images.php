<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Files;

use RapDv\Database\ImageFile;
use RapDv\Network\HttpStatus;
use RapDv\Server\Response;
use RapDv\Server\UploadedFile;

final class Images {
  private const IMAGE_MIME_PREFIX = "image/";
  private const OUTPUT_FORMAT = "webp";

  public static function downloadPhoto(string $key, Response $res): void {
    $imageFile = ImageFile::findByKey($key);
    $data = $imageFile?->file?->loadData();
    if ($data === null) {
      $res->status(HttpStatus::NOT_FOUND)->send("Couldn't find file.");
      return;
    }

    $res->status(HttpStatus::OK)->header("Content-Type", (string) $imageFile->file->mimetype)->send($data);
  }

  public static function deletePhoto(string $key, Response $res): void {
    $result = ImageFile::removeImageByKeyIfItsNotUsed($key);
    $res->status($result["success"] ? HttpStatus::OK : HttpStatus::NOT_FOUND)->send($result["message"]);
  }

  /**
   * Resizes the uploaded image, converts it to WebP, and stores it
   */
  public static function savePhoto(
    ?UploadedFile $file,
    string $storageType,
    int $maxSizePx = ImageProcessor::DEFAULT_MAX_SIZE_PX,
    bool $cropToSquare = false,
    bool $isPublic = false
  ): ImageFile {
    if ($file === null) {
      throw new \InvalidArgumentException("File not found.");
    }
    if (!str_starts_with($file->mimetype, self::IMAGE_MIME_PREFIX)) {
      throw new \InvalidArgumentException("Uploaded file needs to be an image.");
    }

    $imageProcessor = new ImageProcessor();
    try {
      $info = $imageProcessor->processUploadedImage($file->path, $maxSizePx, $cropToSquare, self::OUTPUT_FORMAT);
    } catch (\Throwable $error) {
      throw new \RuntimeException("Error on upload. " . $error->getMessage(), 0, $error);
    }

    return ImageFile::createImage($file->originalname, $storageType, $info->path, $file->encoding, $info->mime, $info->size, $isPublic);
  }
}
