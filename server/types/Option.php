<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Types;

/**
 * An option of a select input
 */
final class Option {
  public function __construct(
    public readonly string $value,
    public readonly ?string $title = null,
    public readonly bool $disabled = false
  ) {
  }
}
