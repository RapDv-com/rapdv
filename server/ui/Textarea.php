<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;
use RapDv\Server\Request;

/**
 * Multiline text field with a label and validation hints
 *
 * @param Request|null $req Shows the value sent in the request, after a form was sent
 * @param array<string, mixed> $attributes Other HTML attributes
 */
function Textarea(
  string $name,
  ?string $label = null,
  bool $hideLabel = false,
  ?string $placeholder = null,
  mixed $value = null,
  ?Request $req = null,
  bool $required = false,
  bool $readOnly = false,
  bool $disabled = false,
  ?int $minLength = null,
  ?int $maxLength = null,
  ?int $rows = null,
  ?string $id = null,
  ?string $class = null,
  ?string $lang = null,
  array $attributes = []
): string {
  $placeholderText = $placeholder ?? FieldMessages::getLabel($name);
  $textareaId = $id ?? "input" . $name;
  $textareaAttributes = [
    "id" => $textareaId,
    "name" => $name,
    "class" => trim("form-control " . ($class ?? "")),
    "placeholder" => $placeholderText,
    "rows" => $rows,
    "required" => $required,
    "readonly" => $readOnly,
    "disabled" => $disabled,
    "minlength" => $minLength,
    "maxlength" => $maxLength,
    ...$attributes
  ];

  ob_start() ?>
  <div class="mb-3">
    <?php if (!$hideLabel): ?>
    <label for="<?= Html::e($textareaId) ?>" class="form-label"><?= Html::e($label ?? $placeholderText) ?> <small><?= $required || $readOnly ? "*" : "" ?></small></label>
    <?php endif ?>
    <textarea<?= Html::attributes($textareaAttributes) ?>><?= Html::e($req?->body[$name] ?? $value) ?></textarea>
    <?= InvalidFeedback(FieldMessages::getInvalidFeedback($lang, $required, null, $minLength, $maxLength)) ?>
  </div>
  <?php return ob_get_clean();
}
