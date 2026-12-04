<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use RapDv\Database\User;

final class Request {
  private const FLASH_SESSION_KEY = "_flash";
  private const METHOD_OVERRIDE_FIELD = "_method";
  private const METHODS_ALLOWED_TO_OVERRIDE = ["PUT", "PATCH", "DELETE"];

  public string $method = "GET";
  /** Path without the query string, e.g. /article/my-post */
  public string $path = "/";
  /** Path with the query string, e.g. /users?page=2 */
  public string $url = "/";
  public string $originalUrl = "/";
  /** @var array<string, mixed> */
  public array $query = [];
  /** @var array<string, mixed> */
  public array $body = [];
  /** @var array<string, string> URL parameters, e.g. :key from /article/:key */
  public array $params = [];
  /** @var array<string, string> Header names are lowercase */
  public array $headers = [];
  /** @var array<string, string> */
  public array $cookies = [];
  /** @var UploadedFile[] Files uploaded to routes with files upload enabled */
  public array $files = [];

  /** @var array<string, mixed> Raw data of uploaded files, usually $_FILES */
  public array $filesData = [];
  public ?User $user = null;
  public ?string $error = null;
  public string $protocol = "http";
  public string $host = "localhost";
  public string $ip = "";
  public string $rawBody = "";
  public SessionStorage $session;

  public function __construct(?SessionStorage $session = null) {
    $this->session = $session ?? new MemorySession();
  }

  public static function fromGlobals(): self {
    $request = new self();
    $request->method = strtoupper($_SERVER["REQUEST_METHOD"] ?? "GET");
    $request->originalUrl = $_SERVER["REQUEST_URI"] ?? "/";
    $request->url = $request->originalUrl;
    $request->path = parse_url($request->originalUrl, PHP_URL_PATH) ?: "/";
    $request->query = $_GET;
    $request->cookies = $_COOKIE;
    $request->filesData = $_FILES;
    $request->headers = self::readHeaders();
    $request->ip = $_SERVER["REMOTE_ADDR"] ?? "";
    $request->host = $request->headers["host"] ?? ($_SERVER["SERVER_NAME"] ?? "localhost");
    $isHttps = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || ($request->headers["x-forwarded-proto"] ?? "") === "https";
    $request->protocol = $isHttps ? "https" : "http";
    $request->readBody();
    return $request;
  }

  /**
   * Creates a request, e.g. for tests
   *
   * @param array<string, mixed> $body
   */
  public static function create(string $method = "GET", string $url = "/", array $body = [], ?SessionStorage $session = null): self {
    $request = new self($session);
    $request->method = strtoupper($method);
    $request->originalUrl = $url;
    $request->url = $url;
    $request->path = parse_url($url, PHP_URL_PATH) ?: "/";
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    $request->query = $query;
    $request->body = $body;
    return $request;
  }

  public function get(string $headerName): ?string {
    return $this->headers[strtolower($headerName)] ?? null;
  }

  public function isLoggedIn(): bool {
    return $this->user !== null;
  }

  /**
   * Adds a message shown to the user on the next rendered page
   */
  public function flash(FlashType $type, mixed $message): void {
    $allMessages = $this->session->get(self::FLASH_SESSION_KEY, []);
    foreach (self::normalizeMessages($message) as $text) {
      $allMessages[$type->value][] = $text;
    }
    $this->session->set(self::FLASH_SESSION_KEY, $allMessages);
  }

  /**
   * Returns all flash messages grouped by type, and removes them from the session
   *
   * @return array<string, string[]>
   */
  public function getFlashMessages(): array {
    $allMessages = $this->session->get(self::FLASH_SESSION_KEY, []);
    $this->session->remove(self::FLASH_SESSION_KEY);
    return is_array($allMessages) ? $allMessages : [];
  }

  /**
   * @return string[]
   */
  private static function normalizeMessages(mixed $message): array {
    if ($message === null || $message === "") {
      return [];
    }
    if ($message instanceof \Throwable) {
      return [$message->getMessage()];
    }
    if (is_array($message)) {
      $messages = [];
      foreach ($message as $entry) {
        $messages = [...$messages, ...self::normalizeMessages($entry)];
      }
      return $messages;
    }
    if (is_scalar($message) || $message instanceof \Stringable) {
      return [(string) $message];
    }
    return [(string) json_encode($message)];
  }

  private function readBody(): void {
    $this->rawBody = (string) file_get_contents("php://input");
    $contentType = strtolower($this->headers["content-type"] ?? "");

    if (str_contains($contentType, "application/json")) {
      $decoded = json_decode($this->rawBody, true);
      $this->body = is_array($decoded) ? $decoded : [];
    } elseif ($this->method === "POST") {
      $this->body = $_POST;
    } elseif (str_contains($contentType, "application/x-www-form-urlencoded")) {
      parse_str($this->rawBody, $parsedBody);
      $this->body = $parsedBody;
    }

    $overriddenMethod = strtoupper((string) ($this->body[self::METHOD_OVERRIDE_FIELD] ?? ""));
    if ($this->method === "POST" && in_array($overriddenMethod, self::METHODS_ALLOWED_TO_OVERRIDE, true)) {
      $this->method = $overriddenMethod;
    }
  }

  /**
   * @return array<string, string>
   */
  private static function readHeaders(): array {
    $headers = [];
    foreach ($_SERVER as $name => $value) {
      if (str_starts_with($name, "HTTP_")) {
        $headers[strtolower(str_replace("_", "-", substr($name, strlen("HTTP_"))))] = (string) $value;
      }
    }
    foreach (["CONTENT_TYPE" => "content-type", "CONTENT_LENGTH" => "content-length"] as $serverName => $headerName) {
      if (isset($_SERVER[$serverName])) {
        $headers[$headerName] = (string) $_SERVER[$serverName];
      }
    }
    return $headers;
  }
}
