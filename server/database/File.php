<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

use RapDv\Files\S3Storage;
use RapDv\Server\UploadedFile;
use RapDv\System\Console;
use RapDv\System\Paths;
use RapDv\Text\Random;

/**
 * @property ?string $key
 * @property bool $isPublic
 * @property ?string $data
 * @property ?string $s3Key
 * @property ?string $name
 * @property ?string $storageType
 * @property ?string $encoding
 * @property ?string $mimetype
 * @property ?int $size
 * @property ?string $md5
 */
class File extends RapDvBaseEntity {
  private const RANDOM_FILE_NAME_LENGTH = 12;
  private const TEMP_FOLDER = "files";
  private const TEMP_FOLDER_PERMISSIONS = 0700;

  protected $table = "files";

  protected $casts = [
    "isPublic" => "boolean",
    "size" => "integer"
  ];

  protected $hidden = ["data"];

  public static function findByKey(?string $key): ?self {
    if ($key === null || $key === "") {
      return null;
    }
    return self::query()->where("key", $key)->oldest(self::CREATED_AT)->first();
  }

  public static function findByKeyOrId(?string $keyOrId): ?self {
    return self::findByKey($keyOrId) ?? self::findById($keyOrId);
  }

  public static function findDuplicate(string $encoding, string $mimetype, int $size, string $md5): ?self {
    if ($mimetype === "" || $md5 === "") {
      throw new \InvalidArgumentException("Not enough data to find duplicate.");
    }

    return self::query()
      ->where(["encoding" => $encoding, "mimetype" => $mimetype, "size" => $size, "md5" => $md5])
      ->oldest(self::CREATED_AT)
      ->first();
  }

  public static function createFileFromUpload(string $storageType, UploadedFile $fileData): self {
    return self::createFile($fileData->originalname, $storageType, $fileData->path, $fileData->encoding, $fileData->mimetype, $fileData->size, false);
  }

  public static function createFile(string $name, string $storageType, string $filePath, string $encoding, string $mimetype, int $size, bool $isPublic): self {
    $content = file_get_contents($filePath);
    if ($content === false) {
      throw new \RuntimeException("Couldn't read file: " . $filePath);
    }

    try {
      return self::createFileFromText($name, $storageType, $content, $encoding, $mimetype, $isPublic, $size);
    } finally {
      self::removeTempFile($filePath);
    }
  }

  /**
   * Stores the content, or returns an existing file with the same content
   */
  public static function createFileFromText(string $name, string $storageType, string $content, string $encoding, string $mimetype, bool $isPublic, ?int $size = null): self {
    $size ??= strlen($content);
    $md5 = md5($content);

    $duplicate = self::findDuplicate($encoding, $mimetype, $size, $md5);
    if ($duplicate !== null) {
      return $duplicate;
    }

    $file = new self([
      "key" => self::generateKey(null, $name),
      "isPublic" => $isPublic,
      "name" => $name,
      "storageType" => $storageType,
      "encoding" => $encoding,
      "mimetype" => $mimetype,
      "size" => $size,
      "md5" => $md5
    ]);

    if ($storageType === FileStorageType::S3) {
      S3Storage::fromEnv()->putObject((string) $file->key, $content, $mimetype);
      $file->s3Key = $file->key;
    } else {
      $file->data = $content;
    }

    $file->save();
    return $file;
  }

  public static function generateTempFilePath(): string {
    $folder = Paths::temp(self::TEMP_FOLDER);
    if (!is_dir($folder)) {
      mkdir($folder, self::TEMP_FOLDER_PERMISSIONS, true);
    }

    do {
      $path = $folder . DIRECTORY_SEPARATOR . Random::generateRandomString(self::RANDOM_FILE_NAME_LENGTH);
    } while (file_exists($path));

    return $path;
  }

  public static function removeTempFile(string $filePath): void {
    if (is_file($filePath) && !unlink($filePath)) {
      Log::addError("Couldn't remove file", "Couldn't remove file: " . $filePath);
    }
  }

  /**
   * Removes the file, if none of the models references it
   */
  public function removeIfItsNotUsed(): bool {
    if (Database::isReferenced(self::class, (string) $this->id)) {
      return false;
    }

    if ($this->storageType === FileStorageType::S3) {
      S3Storage::fromEnv()->deleteObject((string) $this->s3Key);
    }

    $this->delete();
    return true;
  }

  public function loadData(): ?string {
    try {
      if ($this->storageType === FileStorageType::S3) {
        return S3Storage::fromEnv()->getObject((string) $this->s3Key);
      }
      return $this->data;
    } catch (\Throwable $error) {
      Console::error("Couldn't load file data. File key: " . $this->s3Key . ". " . $error->getMessage());
      return null;
    }
  }
}
