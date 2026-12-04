<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Network;

final class HttpResponse {
  /**
   * @param array<string, string> $headers Header names are lowercase
   */
  public function __construct(
    public readonly int $status,
    public readonly string $body,
    public readonly array $headers = []
  ) {
  }

  public function isSuccessful(): bool {
    return $this->status >= HttpStatus::OK && $this->status < HttpStatus::MULTIPLE_CHOICES;
  }

  /**
   * @return array<mixed>
   */
  public function json(): array {
    $decoded = json_decode($this->body, true);
    return is_array($decoded) ? $decoded : [];
  }
}
