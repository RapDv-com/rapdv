<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Probability;

final class ProbabilityEntry {
  public function __construct(public readonly mixed $value, public readonly float $probability) {
  }
}
