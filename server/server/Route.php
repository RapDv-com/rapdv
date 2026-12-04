<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use RapDv\ReqType;

final class Route {
  private string $regex;
  /** @var string[] */
  private array $paramNames = [];

  /**
   * @param \Closure(Request, Response): void $handler
   */
  public function __construct(
    public readonly ReqType $method,
    public readonly string $path,
    public readonly \Closure $handler
  ) {
    $this->regex = $this->buildRegex($path);
  }

  /**
   * Returns URL parameters if the path matches, otherwise null
   *
   * @return array<string, string>|null
   */
  public function match(string $method, string $path): ?array {
    $isMethodMatching = $this->method->value === $method || ($method === "HEAD" && $this->method === ReqType::Get);
    if (!$isMethodMatching || preg_match($this->regex, $path, $matches) !== 1) {
      return null;
    }

    $params = [];
    foreach ($this->paramNames as $index => $name) {
      $params[$name] = rawurldecode($matches[$index + 1] ?? "");
    }
    return $params;
  }

  /**
   * Converts Express style paths, e.g. /article/:key or /files/*, to a regular expression
   */
  private function buildRegex(string $path): string {
    $pattern = preg_replace_callback(
      "/:([A-Za-z0-9_]+)|\\*|[^:*]+/",
      function (array $matches): string {
        if (isset($matches[1]) && $matches[1] !== "") {
          $this->paramNames[] = $matches[1];
          return "([^/]+)";
        }
        if ($matches[0] === "*") {
          $this->paramNames[] = (string) count($this->paramNames);
          return "(.*)";
        }
        return preg_quote($matches[0], "#");
      },
      rtrim($path, "/")
    );
    return "#^" . $pattern . "/?$#i";
  }
}
