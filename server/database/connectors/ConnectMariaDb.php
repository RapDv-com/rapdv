<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database\Connectors;

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Events\Dispatcher;
use RapDv\Database\DatabaseConnection;
use RapDv\Database\UserSession;
use RapDv\System\Env;

final class ConnectMariaDb {
  private const DEFAULT_PORT = 3306;
  private const LOCALHOST = "localhost";
  private const LOCALHOST_IP = "127.0.0.1";
  private const UTC_OFFSET = "+00:00";
  private const SSL_VERIFY_OPTION = "Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT";
  private const SSL_VERIFY_OPTION_BEFORE_PHP_8_4 = "PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT";

  /**
   * Connects to the database from DATABASE_URL, e.g. mariadb://user:password@localhost:3306/database-name
   */
  public static function connect(): DatabaseConnection {
    $databaseUrl = Env::get("DATABASE_URL");
    if ($databaseUrl === null || $databaseUrl === "") {
      throw new \RuntimeException("DATABASE_URL must be set to a valid MariaDB connection string.");
    }

    $url = parse_url($databaseUrl);
    if ($url === false || !isset($url["host"])) {
      throw new \RuntimeException("DATABASE_URL is not a valid MariaDB connection string.");
    }

    $options = [];
    if (Env::isTrue("SKIP_DATABASE_SSL_CHECK")) {
      $options[self::getSslVerifyOption()] = false;
    }

    $capsule = new Capsule();
    $capsule->addConnection([
      "driver" => "mysql",
      // PDO uses a socket for "localhost", use TCP like other MariaDB clients
      "host" => $url["host"] === self::LOCALHOST ? self::LOCALHOST_IP : $url["host"],
      "port" => $url["port"] ?? self::DEFAULT_PORT,
      "database" => rawurldecode(ltrim($url["path"] ?? "", "/")),
      "username" => rawurldecode($url["user"] ?? ""),
      "password" => rawurldecode($url["pass"] ?? ""),
      "charset" => "utf8mb4",
      "collation" => "utf8mb4_unicode_ci",
      "prefix" => "",
      "timezone" => self::UTC_OFFSET,
      "strict" => true,
      "options" => $options
    ]);
    $capsule->setEventDispatcher(new Dispatcher(new Container()));
    $capsule->setAsGlobal();
    $capsule->bootEloquent();

    $sessionStore = new MariaDbSessionStore($capsule->getConnection(), UserSession::DEFAULT_GUEST_EXPIRATION_TIME_SECONDS);
    return new DatabaseConnection($capsule, $sessionStore);
  }

  /**
   * PHP 8.4 moved MySQL options to Pdo\Mysql, and PHP 8.5 deprecates the old PDO constants
   */
  private static function getSslVerifyOption(): int {
    return defined(self::SSL_VERIFY_OPTION) ? constant(self::SSL_VERIFY_OPTION) : constant(self::SSL_VERIFY_OPTION_BEFORE_PHP_8_4);
  }
}
