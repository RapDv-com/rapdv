<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

final class BuiltInEntities {
  /**
   * @return array<class-string<RapDvBaseEntity>>
   */
  public static function getAll(): array {
    return [Log::class, File::class, ImageFile::class, System::class, User::class, UserSession::class];
  }
}
