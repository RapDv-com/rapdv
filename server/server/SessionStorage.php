<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

interface SessionStorage {
  public function getId(): string;

  public function get(string $key, mixed $defaultValue = null): mixed;

  public function set(string $key, mixed $value): void;

  public function remove(string $key): void;

  /**
   * Creates a new session ID and keeps the session data, e.g. on log in, to prevent session fixation
   */
  public function regenerateId(): void;

  /**
   * Updates for how long the session is kept, e.g. after logging in
   */
  public function setLifetime(int $lifetimeSeconds): void;

  public function save(): void;
}
