<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

/**
 * A field found in the form HTML, with validation rules based on its attributes
 */
final class FormField {
  private const TEXT_TYPES = ["text", "password", "email", "url", "search", "tel"];

  /**
   * @param array<string, string> $attributes
   */
  public function __construct(
    public readonly string $name,
    public readonly string $tag,
    public readonly string $type,
    public readonly array $attributes
  ) {
  }

  public function isFile(): bool {
    return $this->tag === "input" && $this->type === "file";
  }

  /**
   * @return ValidationRule[]
   */
  public function getRules(): array {
    $rules = [];
    if ($this->hasAttribute("required")) {
      $rules[] = new ValidationRule(ValidationType::Required);
    }
    if ($this->isFile()) {
      return $rules;
    }

    $isText = $this->tag === "textarea" || ($this->tag === "input" && in_array($this->type, self::TEXT_TYPES, true));
    if ($this->type === "email") {
      $rules[] = new ValidationRule(ValidationType::TypeEmail);
    }
    if ($isText) {
      $rules = [...$rules, ...$this->getTextRules()];
    }
    if ($this->tag === "input" && $this->type === "number") {
      $rules = [...$rules, ...$this->getNumberRules()];
    }
    if ($this->type === "url") {
      $rules[] = new ValidationRule(ValidationType::TypeUrl);
    }
    return $rules;
  }

  private function hasAttribute(string $name): bool {
    return array_key_exists($name, $this->attributes);
  }

  /**
   * @return ValidationRule[]
   */
  private function getTextRules(): array {
    $rules = [];
    $attributeRules = [
      "maxlength" => ValidationType::MaxLength,
      "minlength" => ValidationType::MinLength,
      "pattern" => ValidationType::Pattern,
      "data-equal-to" => ValidationType::EqualTo,
      "data-exactly" => ValidationType::Exactly
    ];
    foreach ($attributeRules as $attribute => $type) {
      if ($this->hasAttribute($attribute)) {
        $value = $this->attributes[$attribute];
        $isLengthRule = $type === ValidationType::MaxLength || $type === ValidationType::MinLength;
        $rules[] = new ValidationRule($type, $isLengthRule ? (int) $value : $value);
      }
    }
    return $rules;
  }

  /**
   * @return ValidationRule[]
   */
  private function getNumberRules(): array {
    $rules = [new ValidationRule(ValidationType::TypeNumber)];
    $attributeRules = ["max" => ValidationType::Max, "min" => ValidationType::Min, "step" => ValidationType::Step];
    foreach ($attributeRules as $attribute => $type) {
      if ($this->hasAttribute($attribute) && is_numeric($this->attributes[$attribute])) {
        $rules[] = new ValidationRule($type, (float) $this->attributes[$attribute]);
      }
    }
    return $rules;
  }
}
