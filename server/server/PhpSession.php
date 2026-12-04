<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use RapDv\Database\Connectors\MariaDbSessionStore;

/**
 * Session stored with the PHP session mechanism and the database session store
 */
final class PhpSession implements SessionStorage {
  public const COOKIE_NAME = "rapdv_sid";

  private int $lifetimeSeconds;

  public function __construct(
    private readonly \SessionHandlerInterface $sessionStore,
    int $lifetimeSeconds,
    private readonly bool $isSecure
  ) {
    $this->lifetimeSeconds = $lifetimeSeconds;
  }

  public function start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
      return;
    }

    ini_set("session.serialize_handler", "php_serialize");
    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");
    ini_set("session.gc_maxlifetime", (string) $this->lifetimeSeconds);
    session_name(self::COOKIE_NAME);
    session_set_cookie_params(["lifetime" => $this->lifetimeSeconds, ...$this->getCookieOptions()]);
    session_set_save_handler($this->sessionStore, false);
    session_start();
  }

  public function getId(): string {
    return (string) session_id();
  }

  public function get(string $key, mixed $defaultValue = null): mixed {
    return $_SESSION[$key] ?? $defaultValue;
  }

  public function set(string $key, mixed $value): void {
    $_SESSION[$key] = $value;
  }

  public function remove(string $key): void {
    unset($_SESSION[$key]);
  }

  public function regenerateId(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_regenerate_id(true);
    }
  }

  public function setLifetime(int $lifetimeSeconds): void {
    $this->lifetimeSeconds = $lifetimeSeconds;
    if ($this->sessionStore instanceof MariaDbSessionStore) {
      $this->sessionStore->setLifetime($lifetimeSeconds);
    }
  }

  /**
   * Sends the cookie with an updated expiration date and writes the session data
   */
  public function save(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      return;
    }

    if (!headers_sent()) {
      setcookie(self::COOKIE_NAME, $this->getId(), [...$this->getCookieOptions(), "expires" => time() + $this->lifetimeSeconds]);
    }
    session_write_close();
  }

  /**
   * @return array<string, mixed>
   */
  private function getCookieOptions(): array {
    return [
      "path" => "/",
      "secure" => $this->isSecure,
      "httponly" => true,
      "samesite" => "Lax"
    ];
  }
}
