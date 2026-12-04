<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Html;

final class HtmlUtils {
  private const SCRIPT_REGEXES = [
    "/<script\\b[^<]*(?:(?!<\\/script>)<[^<]*)*<\\/script>/i",
    "/<style\\b[^<]*(?:(?!<\\/style>)<[^<]*)*<\\/style>/i",
    "/<xml\\b[^<]*(?:(?!<\\/xml>)<[^<]*)*<\\/xml>/i",
    "/<!--[\\s\\S]*?-->/i"
  ];

  public static function sanitizeForInjectionTags(?string $text): ?string {
    if ($text === null || $text === "") {
      return $text;
    }

    foreach (self::SCRIPT_REGEXES as $regex) {
      while (preg_match($regex, $text) === 1) {
        $text = (string) preg_replace($regex, "", $text);
      }
    }

    return $text;
  }

  public static function removeAllTags(?string $text): ?string {
    if ($text === null || $text === "") {
      return $text;
    }
    return (string) preg_replace("/<[\\s\\S]*?>/", "", $text);
  }

  public static function textToHtml(string $text): string {
    return (string) preg_replace("/\\r?\\n/", "<br />", $text);
  }
}
