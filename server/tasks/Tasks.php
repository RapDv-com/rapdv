<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Tasks;

use RapDv\System\Console;
use RapDv\System\Paths;

/**
 * Recurring jobs. PHP handles each request in a short-lived process,
 * so jobs are executed by a separate process: "php rapdv tasks" (runs all the time),
 * or "php rapdv tasks:run" (runs due jobs once, e.g. from cron every minute).
 */
final class Tasks {
  private const STATE_FILE = "tasks-last-runs.json";
  private const MS_IN_SECOND = 1000;

  /** @var array<string, array{job: callable, intervalMs: int}> */
  private static array $jobs = [];

  public static function startJob(string $key, callable $job, int $intervalMs): void {
    self::$jobs[$key] = ["job" => $job, "intervalMs" => $intervalMs];
  }

  public static function stopJob(string $key): void {
    unset(self::$jobs[$key]);
  }

  /**
   * @return string[]
   */
  public static function getJobKeys(): array {
    return array_keys(self::$jobs);
  }

  /**
   * Runs jobs, which weren't run for at least their interval. Returns the number of jobs that were run.
   */
  public static function runDueJobs(): int {
    $lastRuns = self::readLastRuns();
    $nowMs = self::getNowMs();
    $jobsRun = 0;

    foreach (self::$jobs as $key => $jobInfo) {
      $lastRunMs = $lastRuns[$key] ?? 0;
      if ($nowMs - $lastRunMs < $jobInfo["intervalMs"]) {
        continue;
      }

      $lastRuns[$key] = $nowMs;
      self::saveLastRuns($lastRuns);
      self::runJob($key, $jobInfo["job"]);
      $jobsRun++;
    }

    return $jobsRun;
  }

  /**
   * Returns milliseconds until the next job should run
   */
  public static function getMsToNextJob(): int {
    $lastRuns = self::readLastRuns();
    $nowMs = self::getNowMs();
    $waitMs = PHP_INT_MAX;

    foreach (self::$jobs as $key => $jobInfo) {
      $nextRunMs = ($lastRuns[$key] ?? 0) + $jobInfo["intervalMs"];
      $waitMs = min($waitMs, max(0, $nextRunMs - $nowMs));
    }

    return $waitMs;
  }

  private static function runJob(string $key, callable $job): void {
    try {
      Console::info("Running task: " . $key);
      $job();
    } catch (\Throwable $error) {
      Console::error("Task " . $key . " failed. " . $error->getMessage());
    }
  }

  private static function getNowMs(): int {
    return (int) (microtime(true) * self::MS_IN_SECOND);
  }

  /**
   * @return array<string, int>
   */
  private static function readLastRuns(): array {
    $path = Paths::temp(self::STATE_FILE);
    if (!is_file($path)) {
      return [];
    }
    $data = json_decode((string) file_get_contents($path), true);
    return is_array($data) ? $data : [];
  }

  /**
   * @param array<string, int> $lastRuns
   */
  private static function saveLastRuns(array $lastRuns): void {
    $path = Paths::temp(self::STATE_FILE);
    $folder = dirname($path);
    if (!is_dir($folder)) {
      mkdir($folder, 0700, true);
    }
    file_put_contents($path, json_encode($lastRuns), LOCK_EX);
  }
}
