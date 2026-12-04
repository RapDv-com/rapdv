<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Cli;

use RapDv\Database\Migrations\DatabaseMigration;
use RapDv\RapDvApp;
use RapDv\Server\Server;
use RapDv\System\Console;
use RapDv\System\Env;
use RapDv\System\Paths;
use RapDv\Tasks\Tasks;

/**
 * Commands, e.g. "php rapdv start"
 */
final class Cli {
  private const DEFAULT_HOST = "localhost";
  private const DEFAULT_PORT = "3000";
  private const PUBLIC_INDEX = "public/index.php";
  private const PHPUNIT = "vendor/bin/phpunit";
  private const MAX_TASKS_SLEEP_MS = 60 * 1000;
  private const MS_IN_SECOND = 1000;
  private const MICROSECONDS_IN_MS = 1000;
  private const SUCCESS = 0;
  private const FAILURE = 1;

  private const COMMANDS = [
    "start" => "Starts the development server and recurring tasks",
    "tasks" => "Runs recurring tasks all the time, e.g. as a system service in production",
    "tasks:run" => "Runs due recurring tasks once, e.g. from cron every minute",
    "migration:new <Name>" => "Creates a new SQL migration in migrations/",
    "migration:run" => "Runs migrations, which weren't run yet",
    "migration:rollback" => "Reverts the last migration",
    "test" => "Runs tests with PHPUnit"
  ];

  /**
   * @param \Closure(): RapDvApp $createApp
   */
  public function __construct(private readonly \Closure $createApp) {
  }

  /**
   * @param string[] $arguments Command line arguments, without the script name
   */
  public function run(array $arguments): int {
    $command = $arguments[0] ?? "";
    $parameters = array_slice($arguments, 1);

    try {
      return match ($command) {
        "start" => $this->start(),
        "tasks" => $this->runTasks(),
        "tasks:run" => $this->runDueTasks(),
        "migration:new" => $this->createMigration($parameters[0] ?? ""),
        "migration:run" => $this->runMigrations(),
        "migration:rollback" => $this->rollbackMigration(),
        "test" => $this->test($parameters),
        default => $this->showHelp($command)
      };
    } catch (\Throwable $error) {
      Console::error($error->getMessage());
      return self::FAILURE;
    }
  }

  /**
   * Starts the PHP built-in server, and recurring tasks in a separate process
   */
  private function start(): int {
    $host = Env::get("HOST", self::DEFAULT_HOST);
    $port = Env::get("PORT", self::DEFAULT_PORT);
    $projectRoot = Paths::project();

    $tasksProcess = proc_open([PHP_BINARY, $projectRoot . DIRECTORY_SEPARATOR . "rapdv", "tasks"], [], $pipes, $projectRoot);
    Console::info("App runs on http://" . $host . ":" . $port);

    $serverProcess = proc_open([PHP_BINARY, "-S", $host . ":" . $port, self::PUBLIC_INDEX], [], $pipes, $projectRoot);
    $exitCode = is_resource($serverProcess) ? proc_close($serverProcess) : self::FAILURE;

    if (is_resource($tasksProcess)) {
      proc_terminate($tasksProcess);
      proc_close($tasksProcess);
    }
    return $exitCode;
  }

  private function runTasks(): int {
    $this->startRecurringTasks();
    while (true) {
      Tasks::runDueJobs();
      $sleepMs = min(Tasks::getMsToNextJob(), self::MAX_TASKS_SLEEP_MS);
      usleep(max($sleepMs, self::MS_IN_SECOND) * self::MICROSECONDS_IN_MS);
    }
  }

  private function runDueTasks(): int {
    $this->startRecurringTasks();
    $jobsRun = Tasks::runDueJobs();
    Console::info("Tasks run: " . $jobsRun);
    return self::SUCCESS;
  }

  private function startRecurringTasks(): void {
    $server = new Server($this->createApp);
    $app = $server->setupApp();
    $app->startAllRecurringTasks();
    Console::info("Recurring tasks: " . implode(", ", Tasks::getJobKeys()));
  }

  private function createMigration(string $name): int {
    if ($name === "") {
      Console::error("Migration name is required, e.g. php rapdv migration:new Add-users-phone");
      return self::FAILURE;
    }
    $filePath = DatabaseMigration::createMigration($name);
    Console::info("Created migration: " . $filePath);
    return self::SUCCESS;
  }

  private function runMigrations(): int {
    $migrationsRun = $this->createMigrationRunner()->runMigrations();
    Console::info("Migrations run: " . $migrationsRun);
    return self::SUCCESS;
  }

  private function rollbackMigration(): int {
    $migration = $this->createMigrationRunner()->rollback();
    Console::info($migration !== null ? "Reverted migration: " . $migration : "There are no migrations to revert.");
    return self::SUCCESS;
  }

  private function createMigrationRunner(): DatabaseMigration {
    $app = ($this->createApp)();
    $connection = $app->connectDatabase(RapDvApp::isProduction());
    return new DatabaseMigration($connection->getConnection());
  }

  /**
   * @param string[] $parameters Passed to PHPUnit, e.g. --filter LogInPageTest
   */
  private function test(array $parameters): int {
    $phpunitPath = Paths::project(self::PHPUNIT);
    if (!is_file($phpunitPath)) {
      Console::error("PHPUnit is missing. Install it with: composer install");
      return self::FAILURE;
    }

    $process = proc_open([PHP_BINARY, $phpunitPath, ...$parameters], [], $pipes, Paths::project());
    return is_resource($process) ? proc_close($process) : self::FAILURE;
  }

  private function showHelp(string $command): int {
    if ($command !== "" && $command !== "help") {
      Console::error("Unknown command: " . $command);
    }

    $nameWidth = max(array_map("strlen", array_keys(self::COMMANDS)));
    $help = "Usage: php rapdv <command>\n\nCommands:\n";
    foreach (self::COMMANDS as $name => $description) {
      $help .= "  " . str_pad($name, $nameWidth) . "  " . $description . "\n";
    }
    echo $help;
    return $command === "" || $command === "help" ? self::SUCCESS : self::FAILURE;
  }
}
