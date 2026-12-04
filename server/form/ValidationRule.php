<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

final class ValidationRule {
  public function __construct(public readonly ValidationType $type, public readonly mixed $value = null) {
  }
}
