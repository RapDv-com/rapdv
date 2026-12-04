<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv;

final class AppBasicInfo {
  /**
   * @param array<string, mixed>|null $customManifest Replaces the generated manifest.json
   */
  public function __construct(
    public readonly string $name,
    public readonly string $description,
    public readonly string $themeColor,
    public readonly ?array $customManifest = null
  ) {
  }
}
