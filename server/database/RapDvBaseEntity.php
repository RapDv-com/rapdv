<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use RapDv\Text\Random;
use RapDv\Text\TextUtils;

/**
 * Base class for all models stored in the database, based on Eloquent ORM.
 * Each model has a UUID primary key "id", and "createdAt" and "updatedAt" timestamps.
 *
 * @property string $id
 * @property \Illuminate\Support\Carbon $createdAt
 * @property \Illuminate\Support\Carbon $updatedAt
 */
abstract class RapDvBaseEntity extends Model {
  use HasUuids;

  public const CREATED_AT = "createdAt";
  public const UPDATED_AT = "updatedAt";

  /**
   * Columns referencing other models, e.g. ["photoId" => ImageFile::class].
   * They are used to check if an entry is still in use, before it's removed.
   *
   * @var array<string, class-string<RapDvBaseEntity>>
   */
  public const FOREIGN_KEYS = [];

  private const SINGLE_DIGIT = 10;

  /**
   * Values are always set by the code, never directly from a request
   *
   * @var string[]
   */
  protected $guarded = [];

  public function newUniqueId(): string {
    return Random::generateUuid();
  }

  public static function findById(mixed $id): ?static {
    if ($id instanceof RapDvBaseEntity) {
      $id = $id->id;
    }
    if ($id === null || $id === "") {
      return null;
    }
    return static::query()->find((string) $id);
  }

  /**
   * Generates a URL friendly unique value of a column, e.g. "My First Post" -> "my-first-post"
   */
  public static function generateKey(?string $currentId, string $name, string $column = "key", bool $dontReplaceCharacters = false): string {
    $key = (string) TextUtils::accentsToLatin(mb_strtolower($name));
    $key = (string) TextUtils::toKebabCase($key, true);

    if (!$dontReplaceCharacters) {
      $key = (string) preg_replace("/[.,;:\\s]/", "-", $key);
      $key = (string) preg_replace("/[^A-Z0-9\\-_]/i", "_", $key);
    }

    while (true) {
      $query = static::query()->where($column, $key);
      if ($currentId !== null) {
        $query->where("id", "<>", $currentId);
      }
      if (!$query->exists()) {
        return $key;
      }
      $key .= (string) random_int(0, self::SINGLE_DIGIT - 1);
    }
  }
}
