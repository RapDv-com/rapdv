<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use RapDv\Network\HttpStatus;

/**
 * Collects the response and sends it at the end of the request
 */
final class Response {
  private const MIME_TYPES = [
    "html" => "text/html; charset=utf-8",
    "text" => "text/plain; charset=utf-8",
    "txt" => "text/plain; charset=utf-8",
    "xml" => "application/xml; charset=utf-8",
    "json" => "application/json; charset=utf-8",
    "png" => "image/png",
    "jpg" => "image/jpeg",
    "jpeg" => "image/jpeg",
    "webp" => "image/webp",
    "svg" => "image/svg+xml"
  ];

  private int $status = HttpStatus::OK;
  /** @var array<string, string> */
  private array $headers = [];
  private string $body = "";
  private ?string $filePath = null;
  private bool $isFinished = false;

  public function status(int $status): self {
    $this->status = $status;
    return $this;
  }

  public function getStatus(): int {
    return $this->status;
  }

  public function header(string $name, string $value): self {
    $this->headers[$name] = $value;
    return $this;
  }

  public function getHeader(string $name): ?string {
    foreach ($this->headers as $headerName => $value) {
      if (strcasecmp($headerName, $name) === 0) {
        return $value;
      }
    }
    return null;
  }

  /**
   * Sets the content type, e.g. type("xml") or type("application/pdf")
   */
  public function type(string $type): self {
    return $this->header("Content-Type", self::MIME_TYPES[$type] ?? $type);
  }

  public function send(string $body): void {
    if ($this->getHeader("Content-Type") === null) {
      $this->type("html");
    }
    $this->body = $body;
    $this->isFinished = true;
  }

  public function json(mixed $data): void {
    $this->type("json");
    $this->send((string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
  }

  public function sendFile(string $filePath, string $contentType): void {
    $this->type($contentType);
    $this->filePath = $filePath;
    $this->body = "";
    $this->isFinished = true;
  }

  public function redirect(string $url, int $status = HttpStatus::MOVED_TEMPORARILY): void {
    $this->status = $status;
    $this->header("Location", $url);
    $this->body = "";
    $this->isFinished = true;
  }

  /**
   * Clears the response, e.g. to render an error page instead
   */
  public function reset(): void {
    $this->status = HttpStatus::OK;
    $this->headers = [];
    $this->body = "";
    $this->filePath = null;
    $this->isFinished = false;
  }

  public function isFinished(): bool {
    return $this->isFinished;
  }

  public function getBody(): string {
    return $this->filePath !== null ? (string) file_get_contents($this->filePath) : $this->body;
  }

  public function emit(bool $isHeadRequest = false): void {
    if (!headers_sent()) {
      http_response_code($this->status);
      foreach ($this->headers as $name => $value) {
        header($name . ": " . $value);
      }
    }

    if ($isHeadRequest) {
      return;
    }

    if ($this->filePath !== null) {
      readfile($this->filePath);
      return;
    }
    echo $this->body;
  }
}
