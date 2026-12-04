<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use RapDv\Network\HttpStatus;

final class HttpError extends \RuntimeException {
  public function __construct(string $message, public readonly int $status = HttpStatus::INTERNAL_SERVER_ERROR) {
    parent::__construct($message);
  }
}
