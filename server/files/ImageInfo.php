<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Files;

final class ImageInfo {
  public function __construct(
    public readonly string $path,
    public readonly string $format,
    public readonly string $mime,
    public readonly int $size
  ) {
  }
}
