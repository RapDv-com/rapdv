<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

use Illuminate\Database\Connection;
use RapDv\Database\Migrations\DatabaseMigration;

final class Database {
  public const ASC = "asc";
  public const DESC = "desc";

  private static ?DatabaseConnection $connection = null;

  /** @var array<class-string<RapDvBaseEntity>> */
  private static array $models = [];

  /**
   * @param array<class-string<RapDvBaseEntity>> $appModels
   */
  public function init(DatabaseConnection $connection, bool $isProduction, array $appModels): void {
    self::$connection = $connection;
    self::$models = array_values(array_unique([...BuiltInEntities::getAll(), ...$appModels]));

    if (!$isProduction) {
      $databaseMigration = new DatabaseMigration($connection->getConnection());
      $databaseMigration->runMigrationsIfChanged();
    }
  }

  /**
   * @param string[] $customRoles
   */
  public function initDatabaseContent(array $customRoles): void {
    UserRole::setCustomRoles($customRoles);
    System::getSystem();
  }

  public static function isConnected(): bool {
    return self::$connection !== null;
  }

  public static function getConnection(): Connection {
    if (self::$connection === null) {
      throw new \RuntimeException("Database isn't connected yet.");
    }
    return self::$connection->getConnection();
  }

  /**
   * @return array<class-string<RapDvBaseEntity>>
   */
  public static function getModels(): array {
    return self::$models;
  }

  /**
   * Checks if any model references the entry, e.g. if any user has the image as a photo
   *
   * @param class-string<RapDvBaseEntity> $referencedModel
   */
  public static function isReferenced(string $referencedModel, string $id): bool {
    foreach (self::$models as $model) {
      foreach ($model::FOREIGN_KEYS as $column => $targetModel) {
        if (is_a($referencedModel, $targetModel, true) && $model::query()->where($column, $id)->exists()) {
          return true;
        }
      }
    }
    return false;
  }
}
