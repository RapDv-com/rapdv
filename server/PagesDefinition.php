<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv;

/**
 * Paths showing the same page, with their sitemap priority and change frequency
 */
final class PagesDefinition {
  /**
   * @param string[] $paths
   */
  public function __construct(
    public readonly array $paths,
    public readonly float $priority = PageDefinition::DEFAULT_PRIORITY,
    public readonly string $changefreq = PageDefinition::DEFAULT_CHANGE_FREQUENCY
  ) {
  }
}
