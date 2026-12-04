<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

final class PaginatorLink {
  public function __construct(
    public readonly int $page,
    public readonly string $url,
    public readonly bool $isActive,
    public readonly string $spacingClass
  ) {
  }
}
