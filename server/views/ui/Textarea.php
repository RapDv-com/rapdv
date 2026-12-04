<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Multiline text field with a label and validation hints.
 *
 * Required: $name
 * Optional: $label, $hideLabel, $placeholder, $value, $req (shows the value sent in the request), $required, $readOnly, $disabled,
 * $minLength, $maxLength, $rows, $id, $class, $lang, $attributes (other HTML attributes)
 *
 * @var \RapDv\View\View $this
 */

use RapDv\Ui\FieldMessages;

$required ??= false;
$readOnly ??= false;
$valueFromRequest = isset($req) ? ($req->body[$name] ?? null) : null;
$placeholderText = $placeholder ?? FieldMessages::getLabel($name);
$invalidFeedback = FieldMessages::getInvalidFeedback($lang ?? null, $required, null, $minLength ?? null, $maxLength ?? null);
$textareaId = $id ?? "input" . $name;
?>
<div class="mb-3">
  <?php if (!($hideLabel ?? false)): ?>
  <label for="<?= $this->e($textareaId) ?>" class="form-label"><?= $this->e($label ?? $placeholderText) ?> <small><?= $required || $readOnly ? "*" : "" ?></small></label>
  <?php endif ?>
  <textarea<?= $this->attributes([
    "id" => $textareaId,
    "name" => $name,
    "class" => trim("form-control " . ($class ?? "")),
    "placeholder" => $placeholderText,
    "rows" => $rows ?? null,
    "required" => $required,
    "readonly" => $readOnly,
    "disabled" => $disabled ?? false,
    "minlength" => $minLength ?? null,
    "maxlength" => $maxLength ?? null,
    ...($attributes ?? [])
  ]) ?>><?= $this->e($valueFromRequest ?? ($value ?? "")) ?></textarea>
  <div class="invalid-feedback"><?php foreach ($invalidFeedback as $feedback): ?><div><?= $this->e($feedback) ?></div><?php endforeach ?></div>
</div>
