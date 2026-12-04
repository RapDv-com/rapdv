<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;
use RapDv\Server\Request;

/**
 * Form input with a label and validation hints
 *
 * @param Request|null $req Shows the value sent in the request, after a form was sent
 * @param array<string, mixed> $attributes Other HTML attributes, e.g. ["data-equal-to" => "password"]
 */
function Input(
  string $name,
  string $type = "text",
  ?string $label = null,
  ?string $placeholder = null,
  mixed $value = null,
  ?Request $req = null,
  bool $required = false,
  bool $readOnly = false,
  bool $disabled = false,
  ?int $minLength = null,
  ?int $maxLength = null,
  int|float|string|null $min = null,
  int|float|string|null $max = null,
  int|float|string|null $step = null,
  ?string $pattern = null,
  ?string $accept = null,
  ?string $id = null,
  ?string $class = null,
  bool $separateLabel = false,
  string $marginBottomClass = "mb-3",
  ?string $lang = null,
  array $attributes = []
): string {
  $checkedValues = ["on", "true", "checked", "yes", "1"];
  $valueShown = $req?->body[$name] ?? $value;
  $placeholderText = $placeholder ?? FieldMessages::getLabel($name);
  $labelText = $label ?? $placeholderText;
  $markText = $required || $readOnly || $disabled ? "*" : "";
  $invalidFeedback = InvalidFeedback(FieldMessages::getInvalidFeedback($lang, $required, $type, $minLength, $maxLength, $min, $max));
  $inputId = $id ?? "input" . $name;
  $inputAttributes = [
    "id" => $inputId,
    "type" => $type,
    "name" => $name,
    "required" => $required,
    "readonly" => $readOnly,
    "disabled" => $disabled,
    "minlength" => $minLength,
    "maxlength" => $maxLength,
    "min" => $min,
    "max" => $max,
    "step" => $step,
    "pattern" => $pattern,
    "accept" => $accept,
    ...$attributes
  ];

  if ($type === "hidden") {
    return "<input" . Html::attributes([...$inputAttributes, "id" => $id, "value" => $valueShown]) . ">";
  }

  if ($type === "checkbox" || $type === "radio") {
    $checkAttributes = [
      ...$inputAttributes,
      "class" => trim("form-check-input " . ($class ?? "")),
      "aria-label" => $placeholderText,
      "checked" => $type === "checkbox" && in_array((string) ($valueShown ?? ""), $checkedValues, true),
      "value" => $type === "radio" ? $valueShown : null
    ];

    ob_start() ?>
    <div class="<?= Html::e($marginBottomClass) ?>">
      <label class="form-check">
        <input<?= Html::attributes($checkAttributes) ?>>
        <div class="form-check-label"><?= Html::e($labelText) ?></div>
        <?= $invalidFeedback ?>
      </label>
    </div>
    <?php return ob_get_clean();
  }

  if ($separateLabel || $type === "file") {
    $fieldAttributes = [
      ...$inputAttributes,
      "class" => trim("form-control form-control-md " . ($class ?? "")),
      "placeholder" => $placeholderText,
      "value" => $type === "file" ? null : $valueShown
    ];

    ob_start() ?>
    <div class="<?= Html::e($marginBottomClass) ?>">
      <label for="<?= Html::e($inputId) ?>" class="form-label"><?= Html::e($labelText) ?> <small><?= $markText ?></small></label>
      <input<?= Html::attributes($fieldAttributes) ?>>
      <?= $invalidFeedback ?>
    </div>
    <?php return ob_get_clean();
  }

  $floatingAttributes = [...$inputAttributes, "class" => trim("form-control " . ($class ?? "")), "placeholder" => $placeholderText, "value" => $valueShown];

  ob_start() ?>
  <div class="form-floating <?= Html::e($marginBottomClass) ?>">
    <input<?= Html::attributes($floatingAttributes) ?>>
    <label for="<?= Html::e($inputId) ?>"><?= Html::e($labelText) ?> <small><?= $markText ?></small></label>
    <?= $invalidFeedback ?>
  </div>
  <?php return ob_get_clean();
}
