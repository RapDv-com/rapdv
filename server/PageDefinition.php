<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv;

/**
 * A page path with its sitemap priority and change frequency
 */
final class PageDefinition {
  public const DEFAULT_PRIORITY = 0.5;
  public const DEFAULT_CHANGE_FREQUENCY = "weekly";

  public function __construct(
    public readonly string $path,
    public readonly float $priority = self::DEFAULT_PRIORITY,
    public readonly string $changefreq = self::DEFAULT_CHANGE_FREQUENCY
  ) {
  }
}
