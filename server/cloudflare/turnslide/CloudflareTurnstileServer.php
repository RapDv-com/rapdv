<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Cloudflare\Turnslide;

use RapDv\Network\HttpClient;
use RapDv\Server\Request;
use RapDv\System\Console;
use RapDv\System\Env;

final class CloudflareTurnstileServer {
  public const RESPONSE_FIELD = "cf-turnstile-response";
  private const VERIFY_URL = "https://challenges.cloudflare.com/turnstile/v0/siteverify";

  public static function isRequestValidated(Request $req): bool {
    try {
      $response = HttpClient::postForm(self::VERIFY_URL, [
        "secret" => Env::get("CLOUDFLARE_TURNSLIDE_KEY_SERVER", ""),
        "response" => (string) ($req->body[self::RESPONSE_FIELD] ?? "")
      ]);
      return ($response->json()["success"] ?? false) === true;
    } catch (\Throwable $error) {
      Console::error("Couldn't verify Cloudflare Turnstile token. " . $error->getMessage());
      return false;
    }
  }
}
