<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

/**
 * Protects forms against cross-site request forgery.
 * Forms render the {{_csrf}} placeholder, which gets replaced with the session token.
 */
final class Csrf {
  public const FIELD_NAME = "_csrf";
  public const HEADER_NAME = "x-csrf-token";
  public const PLACEHOLDER = "{{_csrf}}";
  private const SESSION_KEY = "_csrfToken";
  private const TOKEN_BYTES = 32;

  public static function getToken(Request $req): string {
    $token = $req->session->get(self::SESSION_KEY);
    if (!is_string($token) || $token === "") {
      $token = bin2hex(random_bytes(self::TOKEN_BYTES));
      $req->session->set(self::SESSION_KEY, $token);
    }
    return $token;
  }

  public static function isRequestValid(Request $req): bool {
    $expectedToken = $req->session->get(self::SESSION_KEY);
    $sentToken = $req->body[self::FIELD_NAME] ?? $req->get(self::HEADER_NAME) ?? "";
    return is_string($expectedToken) && $expectedToken !== "" && is_string($sentToken) && hash_equals($expectedToken, $sentToken);
  }

  public static function injectToken(Request $req, string $html): string {
    if (!str_contains($html, self::PLACEHOLDER)) {
      return $html;
    }
    return str_replace(self::PLACEHOLDER, htmlspecialchars(self::getToken($req), ENT_QUOTES), $html);
  }
}
