<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

/**
 * Finds a form in rendered HTML and reads its fields, so validation rules can be based on the form itself
 */
final class FormHtmlReader {
  private const FIELD_TAGS = ["input", "select", "textarea"];
  private const SKIPPED_ATTRIBUTES = ["disabled", "readonly"];
  private const DEFAULT_INPUT_TYPE = "text";
  private const ARRAY_NAME_SUFFIX = "[]";
  private const UTF8_PREFIX = "<?xml encoding=\"UTF-8\">";

  /**
   * Returns null if there is no matching form
   */
  public static function findForm(string $html, ?string $formName = null): ?\DOMElement {
    $document = new \DOMDocument();
    $previousErrorsSetting = libxml_use_internal_errors(true);
    try {
      $document->loadHTML(self::UTF8_PREFIX . "<div>" . $html . "</div>", LIBXML_NONET | LIBXML_HTML_NODEFDTD);
    } finally {
      libxml_clear_errors();
      libxml_use_internal_errors($previousErrorsSetting);
    }

    foreach ($document->getElementsByTagName("form") as $form) {
      if ($formName === null || $form->getAttribute("name") === $formName) {
        return $form;
      }
    }
    return null;
  }

  /**
   * Fields with a name, which aren't disabled or read only
   *
   * @return FormField[]
   */
  public static function getFields(\DOMElement $form): array {
    $fields = [];
    foreach ($form->getElementsByTagName("*") as $element) {
      $tag = strtolower($element->tagName);
      $name = $element->getAttribute("name");
      if (!in_array($tag, self::FIELD_TAGS, true) || $name === "" || self::isSkipped($element)) {
        continue;
      }

      $type = $tag === "input" ? strtolower($element->getAttribute("type") ?: self::DEFAULT_INPUT_TYPE) : $tag;
      $fieldName = str_ends_with($name, self::ARRAY_NAME_SUFFIX) ? substr($name, 0, -strlen(self::ARRAY_NAME_SUFFIX)) : $name;
      $fields[] = new FormField($fieldName, $tag, $type, self::getAttributes($element));
    }
    return $fields;
  }

  private static function isSkipped(\DOMElement $element): bool {
    foreach (self::SKIPPED_ATTRIBUTES as $attribute) {
      if ($element->hasAttribute($attribute)) {
        return true;
      }
    }
    return false;
  }

  /**
   * @return array<string, string>
   */
  private static function getAttributes(\DOMElement $element): array {
    $attributes = [];
    foreach ($element->attributes as $attribute) {
      $attributes[strtolower($attribute->name)] = $attribute->value;
    }
    return $attributes;
  }
}
