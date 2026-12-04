<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

final class FormParams {
  public function __construct(public readonly bool $success, public readonly FormData $form) {
  }
}
