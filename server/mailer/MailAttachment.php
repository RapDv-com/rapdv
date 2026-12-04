<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Mailer;

final class MailAttachment {
  private const DEFAULT_MIME_TYPE = "application/octet-stream";

  public function __construct(
    public readonly string $fileName,
    public readonly string $content,
    public readonly string $mimeType = self::DEFAULT_MIME_TYPE
  ) {
  }

  public static function fromFile(string $fileName, string $path): self {
    $content = file_get_contents($path);
    if ($content === false) {
      throw new \RuntimeException("Couldn't read attachment: " . $path);
    }
    $mimeType = mime_content_type($path) ?: self::DEFAULT_MIME_TYPE;
    return new self($fileName, $content, $mimeType);
  }
}
