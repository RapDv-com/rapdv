<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Auth;

final class Crypto {
  private const TOKEN_BYTES = 16;

  public static function getRandomToken(): string {
    return bin2hex(random_bytes(self::TOKEN_BYTES));
  }
}
