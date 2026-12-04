<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

final class InputData {
  /**
   * @param string[] $errors
   */
  public function __construct(public readonly string $name, public readonly mixed $value, public readonly array $errors = []) {
  }
}
