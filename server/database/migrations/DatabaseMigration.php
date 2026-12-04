<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database\Migrations;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use RapDv\System\Console;
use RapDv\System\Paths;

/**
 * SQL migrations stored in the "migrations" folder, e.g. 20260304225651-Init-schema.sql
 * Each file has an "-- UP" section, and a "-- DOWN" section used to roll it back.
 * Executed migrations are stored in the "migrations" table.
 */
final class DatabaseMigration {
  public const MIGRATIONS_FOLDER = "migrations";
  private const MIGRATIONS_TABLE = "migrations";
  private const UP_MARKER = "-- UP";
  private const DOWN_MARKER = "-- DOWN";
  private const FILE_EXTENSION = ".sql";
  private const TIMESTAMP_FORMAT = "YmdHis";
  private const FINGERPRINT_FILE = "migrations-fingerprint.txt";
  private const SEMICOLON_PLACEHOLDER = "\u{E000}";
  private const MIGRATION_TEMPLATE = "-- UP\n\n\n-- DOWN\n\n";

  public function __construct(private readonly Connection $connection) {
  }

  /**
   * Creates an empty migration file and returns its name
   */
  public static function createMigration(string $name): string {
    $safeName = trim((string) preg_replace("/[^A-Za-z0-9_-]+/", "-", $name), "-");
    $fileName = gmdate(self::TIMESTAMP_FORMAT) . "-" . ($safeName !== "" ? $safeName : "Migration") . self::FILE_EXTENSION;

    $folder = Paths::project(self::MIGRATIONS_FOLDER);
    if (!is_dir($folder)) {
      mkdir($folder, 0755, true);
    }
    file_put_contents($folder . DIRECTORY_SEPARATOR . $fileName, self::MIGRATION_TEMPLATE);
    return $fileName;
  }

  /**
   * Runs migrations only if migration files changed since the last check. Used in development mode.
   */
  public function runMigrationsIfChanged(): void {
    $fingerprintPath = Paths::temp(self::FINGERPRINT_FILE);
    $databaseName = (string) $this->connection->getDatabaseName();
    $fingerprint = md5($databaseName . $this->countExecutedMigrations() . json_encode($this->getMigrationFilesState()));

    if (is_file($fingerprintPath) && file_get_contents($fingerprintPath) === $fingerprint) {
      return;
    }

    $this->runMigrations();

    $folder = dirname($fingerprintPath);
    if (!is_dir($folder)) {
      mkdir($folder, 0700, true);
    }
    $fingerprintAfterMigrations = md5($databaseName . $this->countExecutedMigrations() . json_encode($this->getMigrationFilesState()));
    file_put_contents($fingerprintPath, $fingerprintAfterMigrations);
  }

  /**
   * Returns 0 if the migrations table doesn't exist yet, e.g. in a new database
   */
  private function countExecutedMigrations(): int {
    if (!$this->connection->getSchemaBuilder()->hasTable(self::MIGRATIONS_TABLE)) {
      return 0;
    }
    return $this->connection->table(self::MIGRATIONS_TABLE)->count();
  }

  public function runMigrations(): int {
    $this->ensureMigrationsTable();

    $executedNames = $this->connection->table(self::MIGRATIONS_TABLE)->pluck("name")->all();
    $migrationsRun = 0;

    foreach ($this->getMigrationFiles() as $fileName) {
      if (in_array($fileName, $executedNames, true)) {
        continue;
      }

      $sections = $this->parseMigration($this->readMigration($fileName));
      if ($sections["up"] === "") {
        continue;
      }

      Console::info("Running migration: " . $fileName);
      $this->executeStatements($sections["up"]);
      $this->connection->table(self::MIGRATIONS_TABLE)->insert(["name" => $fileName]);
      Console::info("Applied: " . $fileName);
      $migrationsRun++;
    }

    if ($migrationsRun === 0) {
      Console::info("No new migrations to run.");
    }
    return $migrationsRun;
  }

  /**
   * Rolls back the last executed migration
   */
  public function rollback(): ?string {
    $this->ensureMigrationsTable();

    $lastMigration = $this->connection->table(self::MIGRATIONS_TABLE)->orderByDesc("id")->first();
    if ($lastMigration === null) {
      Console::info("No migrations to roll back.");
      return null;
    }

    $sections = $this->parseMigration($this->readMigration($lastMigration->name));
    if ($sections["down"] === "") {
      throw new \RuntimeException("Migration \"" . $lastMigration->name . "\" has an empty DOWN section.");
    }

    Console::info("Rolling back migration: " . $lastMigration->name);
    $this->executeStatements($sections["down"]);
    $this->connection->table(self::MIGRATIONS_TABLE)->where("id", $lastMigration->id)->delete();
    Console::info("Rolled back: " . $lastMigration->name);
    return $lastMigration->name;
  }

  /**
   * @return string[]
   */
  private function getMigrationFiles(): array {
    $folder = Paths::project(self::MIGRATIONS_FOLDER);
    if (!is_dir($folder)) {
      return [];
    }

    $files = array_values(array_filter(scandir($folder) ?: [], static fn (string $fileName): bool => str_ends_with($fileName, self::FILE_EXTENSION)));
    sort($files, SORT_STRING);
    return $files;
  }

  /**
   * @return array<string, int>
   */
  private function getMigrationFilesState(): array {
    $state = [];
    foreach ($this->getMigrationFiles() as $fileName) {
      $state[$fileName] = (int) filemtime(Paths::project(self::MIGRATIONS_FOLDER . "/" . $fileName));
    }
    return $state;
  }

  private function readMigration(string $fileName): string {
    $path = Paths::project(self::MIGRATIONS_FOLDER . "/" . $fileName);
    if (!is_file($path)) {
      throw new \RuntimeException("Migration file not found: " . $path);
    }
    return (string) file_get_contents($path);
  }

  /**
   * Sections start with "-- UP" and "-- DOWN" lines. Markers inside other lines, e.g. in inserted text, are ignored.
   *
   * @return array{up: string, down: string}
   */
  private function parseMigration(string $content): array {
    $upLine = self::findMarkerLine($content, self::UP_MARKER, 0);
    if ($upLine === null) {
      throw new \RuntimeException("Migration file must contain a \"" . self::UP_MARKER . "\" section");
    }
    $downLine = self::findMarkerLine($content, self::DOWN_MARKER, $upLine["end"]);
    if ($downLine === null) {
      throw new \RuntimeException("Migration file must contain a \"" . self::DOWN_MARKER . "\" section");
    }

    return [
      "up" => trim(substr($content, $upLine["end"], $downLine["start"] - $upLine["end"])),
      "down" => trim(substr($content, $downLine["end"]))
    ];
  }

  /**
   * @return array{start: int, end: int}|null
   */
  private static function findMarkerLine(string $content, string $marker, int $offset): ?array {
    $markerLine = "/^" . preg_quote($marker, "/") . "[ \\t]*\\r?$/m";
    if (preg_match($markerLine, $content, $match, PREG_OFFSET_CAPTURE, $offset) !== 1) {
      return null;
    }
    $start = $match[0][1];
    return ["start" => $start, "end" => $start + strlen($match[0][0])];
  }

  private function executeStatements(string $sql): void {
    foreach ($this->splitSql($sql) as $statement) {
      $this->connection->unprepared($statement);
    }
  }

  /**
   * Splits SQL by semicolons, but not the ones inside string literals
   *
   * @return string[]
   */
  private function splitSql(string $sql): array {
    // Possessive quantifiers keep long strings, e.g. HTML content, from exhausting the regex stack
    $protectedSql = preg_replace_callback(
      "/'(?:[^'\\\\]++|\\\\.|'')*+'/s",
      static fn (array $match): string => str_replace(";", self::SEMICOLON_PLACEHOLDER, $match[0]),
      $sql
    );
    if ($protectedSql === null) {
      throw new \RuntimeException("Couldn't split SQL of the migration into statements: " . preg_last_error_msg());
    }

    $statements = [];
    foreach (explode(";", $protectedSql) as $statement) {
      $statement = trim(str_replace(self::SEMICOLON_PLACEHOLDER, ";", $statement));
      if ($statement !== "") {
        $statements[] = $statement;
      }
    }
    return $statements;
  }

  private function ensureMigrationsTable(): void {
    $schema = $this->connection->getSchemaBuilder();
    if ($schema->hasTable(self::MIGRATIONS_TABLE)) {
      return;
    }

    $schema->create(self::MIGRATIONS_TABLE, static function (Blueprint $table): void {
      $table->increments("id");
      $table->string("name");
      $table->dateTime("executedAt")->useCurrent();
    });
  }
}
