<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

/**
 * Session kept only in memory, used in tests and command line tools
 */
final class MemorySession implements SessionStorage {
  /** @var array<string, mixed> */
  private array $data = [];
  private string $sessionId;

  public function __construct() {
    $this->sessionId = bin2hex(random_bytes(16));
  }

  public function getId(): string {
    return $this->sessionId;
  }

  public function get(string $key, mixed $defaultValue = null): mixed {
    return $this->data[$key] ?? $defaultValue;
  }

  public function set(string $key, mixed $value): void {
    $this->data[$key] = $value;
  }

  public function remove(string $key): void {
    unset($this->data[$key]);
  }

  public function regenerateId(): void {
    $this->sessionId = bin2hex(random_bytes(16));
  }

  public function setLifetime(int $lifetimeSeconds): void {
  }

  public function save(): void {
  }
}
