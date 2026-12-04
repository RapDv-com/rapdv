<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use RapDv\System\Console;

/**
 * @property ?string $title
 * @property ?string $type
 * @property ?string $description
 */
class Log extends RapDvBaseEntity {
  protected $table = "logs";

  /**
   * Saves a log entry. Errors are only printed, so logging never breaks the app.
   */
  public static function add(string $title, string $type, string $description): ?self {
    if (!Database::isConnected()) {
      return null;
    }

    try {
      $log = new self(["title" => $title, "type" => $type, "description" => $description]);
      $log->save();
      return $log;
    } catch (\Throwable $error) {
      Console::error("Couldn't save log: " . $error->getMessage());
      return null;
    }
  }

  public static function addError(string $title, string $message): void {
    Console::error("Error! " . $title . ", " . $message);
    self::add("Error! " . $title, LogType::Error, $message);
  }

  /**
   * @return Collection<int, Log>
   */
  public static function findAllLogs(int $from, int $limit, ?string $filter, ?string $type = null): Collection {
    return self::filter($filter, $type)->orderByDesc("updatedAt")->skip($from)->take($limit)->get();
  }

  public static function countLogs(?string $filter, ?string $type = null): int {
    return self::filter($filter, $type)->count();
  }

  /**
   * @return Builder<Log>
   */
  private static function filter(?string $filter, ?string $type): Builder {
    $query = self::query();

    if ($filter !== null && $filter !== "") {
      $pattern = "%" . $filter . "%";
      $query->where(static fn (Builder $condition) => $condition
        ->where("title", "like", $pattern)
        ->orWhere("type", "like", $pattern)
        ->orWhere("description", "like", $pattern));
    }

    if ($type !== null && $type !== "") {
      $query->where("type", $type);
    }

    return $query;
  }
}
