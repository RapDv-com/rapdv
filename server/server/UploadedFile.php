<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

final class UploadedFile {
  public function __construct(
    public readonly string $fieldname,
    public readonly string $originalname,
    public readonly string $encoding,
    public readonly string $mimetype,
    public readonly string $destination,
    public readonly string $filename,
    public readonly string $path,
    public readonly int $size
  ) {
  }
}
