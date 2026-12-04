<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Network;

final class UrlBuilder {
  /** @var array<string, mixed> */
  private array $parameters = [];

  public function __construct(private readonly string $baseUrl = "") {
  }

  public function addParameter(string $key, mixed $value): self {
    $this->parameters[$key] = $value;
    return $this;
  }

  public function build(): string {
    if (count($this->parameters) === 0) {
      return $this->baseUrl;
    }
    return $this->baseUrl . "?" . http_build_query($this->parameters, "", "&", PHP_QUERY_RFC3986);
  }
}
