<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

final class FormData {
  /**
   * @param array<string, InputData> $inputs
   * @param array<string, FileData> $files
   */
  public function __construct(public readonly ?string $name = null, public array $inputs = [], public array $files = []) {
  }

  /**
   * Returns the value sent for the input, e.g. $form->getValue("email")
   */
  public function getValue(string $name): mixed {
    return $this->inputs[$name]->value ?? null;
  }
}
