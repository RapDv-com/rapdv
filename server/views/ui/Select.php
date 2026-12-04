<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Select field with a label and validation hints.
 *
 * Required: $name, $options (values as strings, or \RapDv\Types\Option objects)
 * Optional: $label, $hideLabel, $value, $req (shows the value sent in the request), $required, $disabled, $id, $class, $lang,
 * $attributes (other HTML attributes)
 *
 * @var \RapDv\View\View $this
 */

use RapDv\Types\Option;
use RapDv\Ui\FieldMessages;

$required ??= false;
$disabled ??= false;
$valueFromRequest = isset($req) ? ($req->body[$name] ?? null) : null;
$selectedValue = (string) ($valueFromRequest ?? ($value ?? ""));
$labelText = $label ?? FieldMessages::getLabel($name);
$invalidFeedback = FieldMessages::getInvalidFeedback($lang ?? null, $required);
$selectId = $id ?? "input" . $name;
?>
<div class="mb-3">
  <?php if (!($hideLabel ?? false)): ?>
  <label for="<?= $this->e($selectId) ?>" class="form-label"><?= $this->e($labelText) ?> <small><?= $required || $disabled ? "*" : "" ?></small></label>
  <?php endif ?>
  <select<?= $this->attributes([
    "id" => $selectId,
    "name" => $name,
    "class" => trim("form-select form-control-md " . ($class ?? "")),
    "required" => $required,
    "disabled" => $disabled,
    ...($attributes ?? [])
  ]) ?>>
    <?php foreach ($options as $option): ?>
    <?php $option = $option instanceof Option ? $option : new Option((string) $option); ?>
    <option<?= $this->attributes([
      "value" => $option->value,
      "selected" => $option->value === $selectedValue,
      "hidden" => $option->disabled
    ]) ?>><?= $this->e($option->title !== null && trim($option->title) !== "" ? $option->title : FieldMessages::getLabel($option->value)) ?></option>
    <?php endforeach ?>
  </select>
  <div class="invalid-feedback"><?php foreach ($invalidFeedback as $feedback): ?><div><?= $this->e($feedback) ?></div><?php endforeach ?></div>
</div>
