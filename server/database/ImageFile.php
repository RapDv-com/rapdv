<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RapDv\Network\HttpClient;
use RapDv\System\Console;
use RapDv\Tasks\Tasks;

/**
 * @property ?string $key
 * @property ?string $nameDisplayed
 * @property ?string $fileId
 * @property bool $isPublic
 * @property-read ?File $file
 */
class ImageFile extends RapDvBaseEntity {
  public const FOREIGN_KEYS = ["fileId" => File::class];
  public const DEFAULT_IMAGE_URL = "/client/assets/placeholder-image.svg";
  public const REMOVE_UNUSED_IMAGES_OLDER_THEN_SECONDS = 4 * 60 * 60; // 4h
  private const REMOVE_UNUSED_IMAGES_EVERY_MS = 24 * 60 * 60 * 1000; // 24h
  private const REMOVE_UNUSED_IMAGES_TIMER_KEY = "REMOVE_UNUSED_IMAGES";
  private const PHOTO_SIZE_PARAMS = "height=300&width=300";
  private const SIZE_PARAMS = ["height", "width"];
  private const DEFAULT_PHOTO_NAME = "photo";

  protected $table = "image_files";

  protected $casts = [
    "isPublic" => "boolean"
  ];

  /**
   * @return BelongsTo<File, ImageFile>
   */
  public function file(): BelongsTo {
    return $this->belongsTo(File::class, "fileId");
  }

  public static function createImage(string $name, string $storageType, string $filePath, string $encoding, string $mimetype, int $size, bool $isPublic): self {
    $file = File::createFile($name, $storageType, $filePath, $encoding, $mimetype, $size, $isPublic);

    $imageFile = new self([
      "key" => self::generateKey(null, $name),
      "nameDisplayed" => $name,
      "fileId" => $file->id,
      "isPublic" => $isPublic
    ]);
    $imageFile->save();
    return $imageFile;
  }

  public static function createImageFromUrl(string $url, string $storageType, string $defaultMimeType = "image/jpeg", string $defaultEncoding = "7bit", bool $isPublic = false): self {
    if ($url === "") {
      throw new \InvalidArgumentException("URL wasn't provided.");
    }

    $specifySize = false;
    foreach (self::SIZE_PARAMS as $sizeParam) {
      $position = strpos($url, $sizeParam);
      if ($position !== false) {
        $specifySize = true;
        $url = substr($url, 0, $position);
      }
    }
    if ($specifySize) {
      $url .= self::PHOTO_SIZE_PARAMS;
    }

    $response = HttpClient::get($url, ["Accept" => "image/*"]);
    if (!$response->isSuccessful()) {
      throw new \RuntimeException("Photo URL response status was " . $response->status);
    }

    $destination = File::generateTempFilePath();
    file_put_contents($destination, $response->body);
    $mimetype = mime_content_type($destination) ?: $defaultMimeType;

    return self::createImage(self::DEFAULT_PHOTO_NAME, $storageType, $destination, $defaultEncoding, $mimetype, (int) filesize($destination), $isPublic);
  }

  /**
   * Returns the image as a data URL, or the default URL if it doesn't exist
   */
  public static function getImageUrl(?string $imageId, ?string $defaultUrl = null): ?string {
    $image = self::findById($imageId);
    $fileData = $image?->file?->loadData();
    if ($fileData === null || $fileData === "") {
      return $defaultUrl;
    }
    return "data:" . $image->file->mimetype . ";base64," . base64_encode($fileData);
  }

  public static function findByKey(?string $key): ?self {
    if ($key === null || $key === "") {
      return null;
    }
    return self::query()->with("file")->where("key", $key)->oldest(self::CREATED_AT)->first();
  }

  public static function findByKeyOrId(?string $keyOrId): ?self {
    return self::findByKey($keyOrId) ?? self::findById($keyOrId);
  }

  /**
   * @return Collection<int, ImageFile>
   */
  public static function findImages(?string $filter, int $fromPosition, int $max): Collection {
    return self::filter($filter)->oldest(self::CREATED_AT)->skip($fromPosition)->take($max)->get();
  }

  public static function countImages(?string $filter): int {
    return self::filter($filter)->count();
  }

  /**
   * @param string[] $imageIds
   * @return array<int, array{key: ?string, name: ?string, mimetype: ?string, sizeBytes: ?int}>
   */
  public static function getImageDataFromIds(array $imageIds): array {
    $imageData = [];
    foreach (self::query()->with("file")->whereIn("id", $imageIds)->get() as $image) {
      $imageData[] = [
        "key" => $image->key,
        "name" => $image->nameDisplayed,
        "mimetype" => $image->file?->mimetype,
        "sizeBytes" => $image->file?->size
      ];
    }
    return $imageData;
  }

  /**
   * @param array<int, array{key?: string}> $imageData
   * @return string[]
   */
  public static function getImageIdsFromData(array $imageData): array {
    $keys = array_filter(array_map(static fn (array $entry): ?string => $entry["key"] ?? null, $imageData));
    return self::query()->whereIn("key", $keys)->pluck("id")->all();
  }

  /**
   * @return array{success: bool, message: string}
   */
  public static function removeImageByKeyIfItsNotUsed(string $key): array {
    $imageFile = self::findByKey($key);
    if ($imageFile === null) {
      return ["success" => false, "message" => "Couldn't find file."];
    }

    $wasRemoved = $imageFile->removeImageIfItsNotUsed();
    $message = $wasRemoved ? "Photo was removed." : "Photo wasn't removed because it might be still in use.";
    return ["success" => true, "message" => $message];
  }

  public static function removeAllUnusedImages(): void {
    Console::info("Removing unused images...");

    $imagesRemoved = 0;
    $imagesKept = 0;
    foreach (self::query()->oldest(self::CREATED_AT)->lazy() as $image) {
      if ($image->removeImageIfItsNotUsed()) {
        $imagesRemoved++;
      } else {
        $imagesKept++;
      }
    }

    $message = "Finished removing unused images. Removed " . $imagesRemoved . ". Kept " . $imagesKept . ". Total " . ($imagesRemoved + $imagesKept) . ".";
    Console::info($message);
    Log::add("Removed unused images.", LogType::RecurringJobStarted, $message);
  }

  public static function startJobForRemovingAllUnusedImages(): void {
    Tasks::startJob(self::REMOVE_UNUSED_IMAGES_TIMER_KEY, [self::class, "removeAllUnusedImages"], self::REMOVE_UNUSED_IMAGES_EVERY_MS);
  }

  public static function stopJobForRemovingAllUnusedImages(): void {
    Tasks::stopJob(self::REMOVE_UNUSED_IMAGES_TIMER_KEY);
  }

  public function removeWithFile(): void {
    $file = $this->file;
    $this->delete();
    $file?->removeIfItsNotUsed();
  }

  /**
   * Removes the image if it's not new and none of the models references it
   */
  public function removeImageIfItsNotUsed(): bool {
    $isNew = $this->createdAt === null || $this->createdAt->getTimestamp() + self::REMOVE_UNUSED_IMAGES_OLDER_THEN_SECONDS >= time();
    if ($isNew || Database::isReferenced(self::class, (string) $this->id)) {
      return false;
    }

    $this->removeWithFile();
    return true;
  }

  /**
   * @return Builder<ImageFile>
   */
  private static function filter(?string $filter): Builder {
    $query = self::query()->with("file");
    if ($filter !== null && $filter !== "") {
      $pattern = "%" . $filter . "%";
      $query->where(static fn (Builder $condition) => $condition->where("key", "like", $pattern)->orWhere("nameDisplayed", "like", $pattern));
    }
    return $query;
  }
}
