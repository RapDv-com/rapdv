<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database\Connectors;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use RapDv\System\Console;

/**
 * Stores PHP sessions in MariaDB, so they work with many PHP processes and servers.
 * The table is created automatically, when it's used for the first time.
 */
final class MariaDbSessionStore implements \SessionHandlerInterface, \SessionUpdateTimestampHandlerInterface {
  public const TABLE_NAME = "user_sessions_store";
  private const TABLE_MISSING_ERROR_CODE = "42S02";
  private const SESSION_ID_LENGTH = 128;

  public function __construct(private readonly Connection $connection, private int $lifetimeSeconds) {
  }

  public function setLifetime(int $lifetimeSeconds): void {
    $this->lifetimeSeconds = $lifetimeSeconds;
  }

  public function open(string $path, string $name): bool {
    return true;
  }

  public function close(): bool {
    return true;
  }

  public function read(string $id): string|false {
    try {
      $data = $this->withTable(fn (): mixed => $this->connection->table(self::TABLE_NAME)
        ->where("session_id", $id)
        ->where("expires", ">", time())
        ->value("data"));
    } catch (\Throwable $error) {
      Console::error("Couldn't read session. " . $error->getMessage());
      return "";
    }

    // Ignore data that can't be read, e.g. stored by an older version of the app
    $isValid = is_string($data) && ($data === "" || @unserialize($data, ["allowed_classes" => false]) !== false || $data === serialize(false));
    return $isValid ? $data : "";
  }

  public function write(string $id, string $data): bool {
    try {
      $this->withTable(fn (): mixed => $this->connection->table(self::TABLE_NAME)->upsert(
        [["session_id" => $id, "expires" => time() + $this->lifetimeSeconds, "data" => $data]],
        ["session_id"],
        ["expires", "data"]
      ));
      return true;
    } catch (\Throwable $error) {
      Console::error("Couldn't save session. " . $error->getMessage());
      return false;
    }
  }

  public function destroy(string $id): bool {
    try {
      $this->withTable(fn (): mixed => $this->connection->table(self::TABLE_NAME)->where("session_id", $id)->delete());
      return true;
    } catch (\Throwable $error) {
      Console::error("Couldn't remove session. " . $error->getMessage());
      return false;
    }
  }

  /**
   * Used by the strict session mode, to accept only IDs created by the server
   */
  public function validateId(string $id): bool {
    try {
      return (bool) $this->withTable(fn (): mixed => $this->connection->table(self::TABLE_NAME)
        ->where("session_id", $id)
        ->where("expires", ">", time())
        ->exists());
    } catch (\Throwable $error) {
      Console::error("Couldn't validate session. " . $error->getMessage());
      return false;
    }
  }

  /**
   * Extends the session, when its data didn't change
   */
  public function updateTimestamp(string $id, string $data): bool {
    try {
      $this->withTable(fn (): mixed => $this->connection->table(self::TABLE_NAME)
        ->where("session_id", $id)
        ->update(["expires" => time() + $this->lifetimeSeconds]));
      return true;
    } catch (\Throwable $error) {
      Console::error("Couldn't update session. " . $error->getMessage());
      return false;
    }
  }

  public function gc(int $max_lifetime): int|false {
    try {
      return (int) $this->withTable(fn (): mixed => $this->connection->table(self::TABLE_NAME)->where("expires", "<", time())->delete());
    } catch (\Throwable $error) {
      Console::error("Couldn't remove expired sessions. " . $error->getMessage());
      return false;
    }
  }

  private function withTable(\Closure $query): mixed {
    try {
      return $query();
    } catch (QueryException $error) {
      if ($error->getCode() !== self::TABLE_MISSING_ERROR_CODE) {
        throw $error;
      }
      $this->createTable();
      return $query();
    }
  }

  private function createTable(): void {
    $this->connection->getSchemaBuilder()->create(self::TABLE_NAME, static function (Blueprint $table): void {
      $table->string("session_id", self::SESSION_ID_LENGTH)->primary();
      $table->unsignedInteger("expires")->index();
      $table->mediumText("data")->nullable();
    });
  }
}
