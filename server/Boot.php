<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv;

use RapDv\Cli\Cli;
use RapDv\Server\Server;
use RapDv\System\Env;
use RapDv\System\Paths;

require_once __DIR__ . "/Autoloader.php";

/**
 * Starts the app: public/index.php for HTTP requests, the "rapdv" script for commands
 */
final class Boot {
  private const TIMEZONE = "UTC";
  private const COMPOSER_AUTOLOAD = "vendor/autoload.php";

  /**
   * @param \Closure(): RapDvApp $createApp
   */
  public static function startHttp(string $projectRoot, \Closure $createApp): void {
    // Warnings printed in a page would be sent before headers and break redirects, so they are only logged
    ini_set("display_errors", "0");
    ini_set("log_errors", "1");
    self::prepare($projectRoot);
    $server = new Server($createApp);
    $server->handleRequest();
  }

  /**
   * @param string[] $arguments
   * @param \Closure(): RapDvApp $createApp
   */
  public static function startCli(string $projectRoot, array $arguments, \Closure $createApp): int {
    self::prepare($projectRoot);
    $cli = new Cli($createApp);
    return $cli->run($arguments);
  }

  public static function prepare(string $projectRoot): void {
    date_default_timezone_set(self::TIMEZONE);
    require_once $projectRoot . DIRECTORY_SEPARATOR . self::COMPOSER_AUTOLOAD;
    Autoloader::register($projectRoot);
    Paths::init($projectRoot, dirname(__DIR__));
    Env::load();
  }
}
