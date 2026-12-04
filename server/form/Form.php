<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

use Illuminate\Support\Carbon;
use RapDv\Database\RapDvBaseEntity;
use RapDv\Server\FlashType;
use RapDv\Server\Request;
use RapDv\System\Console;
use RapDv\Text\TextUtils;

/**
 * Validates data sent with forms. Validation rules are read from the form HTML, e.g. required, type="email", maxlength,
 * so the same rules are used by the browser and by the server.
 *
 * Example: $params = Form::getParams($req, LogInPage::render($req)); then $params->form->getValue("email")
 */
final class Form {
  private const STEP_PRECISION = 10000;
  private const URL_SCHEME_SEPARATOR = "://";
  private const DEFAULT_URL_SCHEME = "http://";
  private const PATTERN_DELIMITER = "\x01";

  /**
   * Validates the request against the form found in the HTML. Errors are added as flash messages.
   *
   * @param string|null $formName Name of the form to use, when the HTML contains many forms
   */
  public static function getParams(Request $req, string $html, ?string $formName = null): FormParams {
    $formElement = FormHtmlReader::findForm($html, $formName);
    if ($formElement === null) {
      Console::warn("Couldn't find form" . ($formName !== null ? " '" . $formName . "'" : "") . " to validate.");
      return new FormParams($req->error === null, new FormData($formName));
    }

    $form = new FormData($formElement->getAttribute("name") ?: null);
    $errors = [];

    foreach (FormHtmlReader::getFields($formElement) as $field) {
      if ($field->isFile()) {
        $file = self::findFile($req, $field->name);
        $fileErrors = self::checkFile($field->name, $file, $field->getRules());
        $form->files[$field->name] = new FileData($field->name, $file, $fileErrors);
        $errors = [...$errors, ...$fileErrors];
        continue;
      }

      $inputErrors = self::checkInput($req, $field->name, $field->getRules());
      $form->inputs[$field->name] = new InputData($field->name, $req->body[$field->name] ?? null, $inputErrors);
      $errors = [...$errors, ...$inputErrors];
    }

    if (count($errors) > 0) {
      $req->flash(FlashType::Errors, $errors);
    }

    return new FormParams(count($errors) === 0 && $req->error === null, $form);
  }

  /**
   * Validates request parameters without a form, e.g. ["email" => [new ValidationRule(ValidationType::Required)]]
   *
   * @param array<string, ValidationRule[]> $inputs
   * @return string[] Errors
   */
  public static function checkParams(Request $req, array $inputs): array {
    $errors = [];
    foreach ($inputs as $name => $rules) {
      $errors = [...$errors, ...self::checkInput($req, $name, $rules)];
    }
    return $errors;
  }

  /**
   * Finds an existing entry, or creates a new one when the URL parameter is empty, e.g. /publish vs /publish/:key
   *
   * @param class-string<RapDvBaseEntity> $modelClass
   * @param array<string, mixed> $where
   */
  public static function editEntry(?string $urlParameter, string $modelClass, array $where): EditedEntry {
    $isNew = $urlParameter === null || $urlParameter === "";
    $entry = $isNew ? new $modelClass() : $modelClass::query()->where($where)->first();
    return new EditedEntry($isNew, $entry);
  }

  public static function getOptionalDateFromForm(FormData $form, string $paramName): ?Carbon {
    $dateText = trim((string) ($form->getValue($paramName) ?? ""));
    if ($dateText === "") {
      return null;
    }

    try {
      return Carbon::parse($dateText);
    } catch (\Throwable $error) {
      return null;
    }
  }

  /**
   * @param ValidationRule[] $rules
   * @return string[]
   */
  private static function checkInput(Request $req, string $name, array $rules): array {
    $value = $req->body[$name] ?? null;
    $isRequired = count(array_filter($rules, static fn (ValidationRule $rule): bool => $rule->type === ValidationType::Required)) > 0;
    $isValueDefined = !self::isEmpty($value);
    $checkFormat = $isRequired || $isValueDefined;
    $fieldTitle = "'" . TextUtils::toTitleCase($name, true) . "'";

    $errors = [];
    foreach ($rules as $rule) {
      $isFormatRule = $rule->type !== ValidationType::Required && $rule->type !== ValidationType::EqualTo && $rule->type !== ValidationType::Exactly;
      if ($isFormatRule && !$checkFormat) {
        continue;
      }

      $message = self::validate($req, $rule, $value);
      if ($message !== null) {
        $errors[] = $fieldTitle . " " . $message;
      }
    }
    return $errors;
  }

  /**
   * Returns an error message, or null if the value is valid
   */
  private static function validate(Request $req, ValidationRule $rule, mixed $value): ?string {
    $text = is_scalar($value) ? (string) $value : "";
    $ruleValue = $rule->value;

    return match ($rule->type) {
      ValidationType::Required => self::isEmpty($value) ? "is required." : null,
      ValidationType::TypeEmail => filter_var($text, FILTER_VALIDATE_EMAIL) === false ? "needs to be a valid email." : null,
      ValidationType::TypeNumber => !is_numeric($text) ? "needs to be a valid number." : null,
      ValidationType::TypeUrl => !self::isUrl($text) ? "needs to be a valid URL." : null,
      ValidationType::MinLength => mb_strlen($text) < $ruleValue ? "needs to be at least " . $ruleValue . " characters long." : null,
      ValidationType::MaxLength => mb_strlen($text) > $ruleValue ? "needs to be at most " . $ruleValue . " characters long." : null,
      ValidationType::Min => !is_numeric($text) || (float) $text < $ruleValue ? "needs to be at least " . self::formatNumber($ruleValue) . "." : null,
      ValidationType::Max => !is_numeric($text) || (float) $text > $ruleValue ? "needs to be at most " . self::formatNumber($ruleValue) . "." : null,
      ValidationType::Step => !self::isMultipleOf($text, (float) $ruleValue) ? "needs to be divisible by " . self::formatNumber($ruleValue) . "." : null,
      ValidationType::Pattern => !self::matchesPattern($text, (string) $ruleValue) ? "needs to match formula: " . $ruleValue . "." : null,
      ValidationType::EqualTo => trim($text) !== trim((string) ($req->body[$ruleValue] ?? ""))
        ? "needs to have the same value as: '" . TextUtils::toTitleCase((string) $ruleValue) . "'."
        : null,
      ValidationType::Exactly => $text !== (string) $ruleValue ? "needs to have this exact value: '" . $ruleValue . "'." : null
    };
  }

  /**
   * @param ValidationRule[] $rules
   * @return string[]
   */
  private static function checkFile(string $name, mixed $file, array $rules): array {
    foreach ($rules as $rule) {
      if ($rule->type === ValidationType::Required && $file === null) {
        return ["'" . TextUtils::toTitleCase($name, true) . "' is required."];
      }
    }
    return [];
  }

  private static function findFile(Request $req, string $name): mixed {
    foreach ($req->files as $file) {
      if ($file->fieldname === $name) {
        return $file;
      }
    }
    return null;
  }

  private static function isEmpty(mixed $value): bool {
    if (is_array($value)) {
      return count($value) === 0;
    }
    return $value === null || (string) $value === "";
  }

  private static function isUrl(string $text): bool {
    $url = str_contains($text, self::URL_SCHEME_SEPARATOR) ? $text : self::DEFAULT_URL_SCHEME . $text;
    $host = (string) parse_url($url, PHP_URL_HOST);
    return filter_var($url, FILTER_VALIDATE_URL) !== false && str_contains($host, ".");
  }

  private static function isMultipleOf(string $text, float $step): bool {
    if (!is_numeric($text) || $step == 0) {
      return true;
    }
    $valueSafe = (int) round((float) $text * self::STEP_PRECISION);
    $stepSafe = (int) round($step * self::STEP_PRECISION);
    return $stepSafe === 0 || $valueSafe % $stepSafe === 0;
  }

  /**
   * Patterns work like the HTML pattern attribute, they need to match the whole value
   */
  private static function matchesPattern(string $text, string $pattern): bool {
    $result = @preg_match(self::PATTERN_DELIMITER . "^(?:" . $pattern . ")$" . self::PATTERN_DELIMITER . "u", $text);
    if ($result === false) {
      Console::warn("Invalid input pattern: " . $pattern);
      return true;
    }
    return $result === 1;
  }

  private static function formatNumber(mixed $value): string {
    $number = (float) $value;
    return $number == floor($number) ? (string) (int) $number : (string) $number;
  }
}
