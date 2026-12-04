<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use RapDv\Database\Connectors\MariaDbSessionStore;

final class DatabaseConnection {
  public function __construct(
    public readonly Capsule $capsule,
    public readonly MariaDbSessionStore $sessionStore
  ) {
  }

  public function getConnection(): Connection {
    return $this->capsule->getConnection();
  }

  public function close(): void {
    $this->capsule->getDatabaseManager()->disconnect();
  }
}
