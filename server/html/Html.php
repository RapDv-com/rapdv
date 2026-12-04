<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Html;

/**
 * Helpers for writing HTML in page methods, e.g. <?= Html::e($post->title) ?>
 */
final class Html {
  private const VALID_ATTRIBUTE_NAME = "/^[a-zA-Z_:@][-a-zA-Z0-9_:.@]*$/";

  /**
   * Escapes text, so it can be safely used in HTML content and attributes
   */
  public static function e(mixed $value): string {
    if ($value === null || is_bool($value)) {
      return "";
    }
    if ($value instanceof \DateTimeInterface) {
      $value = $value->format(\DateTimeInterface::ATOM);
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, "UTF-8");
  }

  /**
   * Renders HTML attributes. Null and false values are skipped, true renders the attribute name only.
   *
   * @param array<string, mixed> $attributes
   */
  public static function attributes(array $attributes): string {
    $html = "";
    foreach ($attributes as $name => $value) {
      if ($value === null || $value === false || preg_match(self::VALID_ATTRIBUTE_NAME, (string) $name) !== 1) {
        continue;
      }
      $html .= $value === true ? " " . $name : " " . $name . "=\"" . self::e($value) . "\"";
    }
    return $html;
  }
}
