<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

use RapDv\Server\UploadedFile;

final class FileData {
  /**
   * @param string[] $errors
   */
  public function __construct(public readonly string $name, public readonly ?UploadedFile $value, public readonly array $errors = []) {
  }
}
