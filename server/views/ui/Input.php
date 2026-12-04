<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Form input with a label and validation hints.
 *
 * Required: $name
 * Optional: $type, $label, $placeholder, $value, $req (shows the value sent in the request), $required, $readOnly, $disabled,
 * $minLength, $maxLength, $min, $max, $step, $pattern, $accept, $id, $class, $separateLabel, $marginBottomClass, $lang,
 * $attributes (other HTML attributes, e.g. ["data-equal-to" => "password"])
 *
 * @var \RapDv\View\View $this
 */

use RapDv\Ui\FieldMessages;

$type ??= "text";
$required ??= false;
$readOnly ??= false;
$disabled ??= false;
$marginBottomClass ??= "mb-3";
$checkedValues = ["on", "true", "checked", "yes", "1"];

$valueFromRequest = isset($req) ? ($req->body[$name] ?? null) : null;
$valueShown = $valueFromRequest ?? ($value ?? null);
$placeholderText = $placeholder ?? FieldMessages::getLabel($name);
$labelText = $label ?? $placeholderText;
$markText = $required || $readOnly || $disabled ? "*" : "";
$invalidFeedback = FieldMessages::getInvalidFeedback($lang ?? null, $required, $type, $minLength ?? null, $maxLength ?? null, $min ?? null, $max ?? null);

$inputAttributes = [
  "id" => $id ?? "input" . $name,
  "type" => $type,
  "name" => $name,
  "required" => $required,
  "readonly" => $readOnly,
  "disabled" => $disabled,
  "minlength" => $minLength ?? null,
  "maxlength" => $maxLength ?? null,
  "min" => $min ?? null,
  "max" => $max ?? null,
  "step" => $step ?? null,
  "pattern" => $pattern ?? null,
  "accept" => $accept ?? null,
  ...($attributes ?? [])
];
?>
<?php if ($type === "hidden"): ?>
<input<?= $this->attributes([...$inputAttributes, "id" => $id ?? null, "value" => $valueShown]) ?>>
<?php elseif ($type === "checkbox" || $type === "radio"): ?>
<?php $isChecked = $type === "checkbox" && in_array((string) ($valueShown ?? ""), $checkedValues, true); ?>
<div class="<?= $this->e($marginBottomClass) ?>">
  <label class="form-check">
    <input<?= $this->attributes([...$inputAttributes, "class" => trim("form-check-input " . ($class ?? "")), "aria-label" => $placeholderText, "checked" => $isChecked, "value" => $type === "radio" ? $valueShown : null]) ?>>
    <div class="form-check-label"><?= $this->e($labelText) ?></div>
    <div class="invalid-feedback"><?php foreach ($invalidFeedback as $feedback): ?><div><?= $this->e($feedback) ?></div><?php endforeach ?></div>
  </label>
</div>
<?php elseif (($separateLabel ?? false) || $type === "file"): ?>
<div class="<?= $this->e($marginBottomClass) ?>">
  <label for="<?= $this->e($inputAttributes["id"]) ?>" class="form-label"><?= $this->e($labelText) ?> <small><?= $markText ?></small></label>
  <input<?= $this->attributes([...$inputAttributes, "class" => trim("form-control form-control-md " . ($class ?? "")), "placeholder" => $placeholderText, "value" => $type === "file" ? null : $valueShown]) ?>>
  <div class="invalid-feedback"><?php foreach ($invalidFeedback as $feedback): ?><div><?= $this->e($feedback) ?></div><?php endforeach ?></div>
</div>
<?php else: ?>
<div class="form-floating <?= $this->e($marginBottomClass) ?>">
  <input<?= $this->attributes([...$inputAttributes, "class" => trim("form-control " . ($class ?? "")), "placeholder" => $placeholderText, "value" => $valueShown]) ?>>
  <label for="<?= $this->e($inputAttributes["id"]) ?>"><?= $this->e($labelText) ?> <small><?= $markText ?></small></label>
  <div class="invalid-feedback"><?php foreach ($invalidFeedback as $feedback): ?><div><?= $this->e($feedback) ?></div><?php endforeach ?></div>
</div>
<?php endif ?>
