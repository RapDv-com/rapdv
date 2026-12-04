<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Lang\Translation;
use RapDv\Text\TextUtils;

/**
 * Texts shown next to form fields: labels generated from names and validation hints
 */
final class FieldMessages {
  public const DEFAULT_LANG = "en";
  private const TRANSLATIONS_FILE = "FieldMessages.lang.csv";
  private const TYPE_MESSAGES = [
    "email" => "Field needs to be a valid email",
    "number" => "Field needs to be a valid number",
    "url" => "Field needs to be a valid URL"
  ];

  /**
   * Generates a label from the field name, e.g. "firstName" -> "First Name"
   */
  public static function getLabel(string $name): string {
    return (string) TextUtils::toTitleCase($name, true);
  }

  /**
   * Validation hints shown by Bootstrap, when a field is invalid
   *
   * @return string[]
   */
  public static function getInvalidFeedback(
    ?string $lang,
    bool $required,
    ?string $type = null,
    int|string|null $minLength = null,
    int|string|null $maxLength = null,
    int|float|string|null $min = null,
    int|float|string|null $max = null
  ): array {
    $translation = new Translation($lang ?? self::DEFAULT_LANG, __DIR__ . DIRECTORY_SEPARATOR . self::TRANSLATIONS_FILE);
    $feedback = [];

    if ($required) {
      $feedback[] = $translation->get("Field is required");
    }

    if ($minLength !== null && $maxLength !== null) {
      $feedback[] = self::fill($translation->get("Field needs to be between {min} and {max} characters"), $minLength, $maxLength);
    } elseif ($maxLength !== null) {
      $feedback[] = self::fill($translation->get("Field needs to be at most {max} characters"), null, $maxLength);
    } elseif ($minLength !== null) {
      $feedback[] = self::fill($translation->get("Field needs to be at least {min} characters"), $minLength, null);
    }

    if ($type !== null && isset(self::TYPE_MESSAGES[$type])) {
      $feedback[] = $translation->get(self::TYPE_MESSAGES[$type]);
    }

    if ($min !== null && $max !== null) {
      $feedback[] = self::fill($translation->get("Field needs to be between {min} and {max}"), $min, $max);
    } elseif ($max !== null) {
      $feedback[] = self::fill($translation->get("Field needs to be at most {max}"), null, $max);
    } elseif ($min !== null) {
      $feedback[] = self::fill($translation->get("Field needs to be at least {min}"), $min, null);
    }

    return $feedback;
  }

  private static function fill(string $text, mixed $min, mixed $max): string {
    return str_replace(["{min}", "{max}"], [(string) $min, (string) $max], $text);
  }
}
