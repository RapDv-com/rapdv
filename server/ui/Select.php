<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;
use RapDv\Server\Request;
use RapDv\Types\Option;

/**
 * Select field with a label and validation hints
 *
 * @param array<int, string|Option> $options
 * @param Request|null $req Shows the value sent in the request, after a form was sent
 * @param array<string, mixed> $attributes Other HTML attributes
 */
function Select(
  string $name,
  array $options,
  ?string $label = null,
  bool $hideLabel = false,
  mixed $value = null,
  ?Request $req = null,
  bool $required = false,
  bool $disabled = false,
  ?string $id = null,
  ?string $class = null,
  ?string $lang = null,
  array $attributes = []
): string {
  $selectedValue = (string) ($req?->body[$name] ?? $value ?? "");
  $selectId = $id ?? "input" . $name;
  $selectAttributes = [
    "id" => $selectId,
    "name" => $name,
    "class" => trim("form-select form-control-md " . ($class ?? "")),
    "required" => $required,
    "disabled" => $disabled,
    ...$attributes
  ];
  $options = array_map(static fn (string|Option $option): Option => $option instanceof Option ? $option : new Option($option), $options);
  $getTitle = static fn (Option $option): string => trim($option->title ?? "") !== "" ? $option->title : FieldMessages::getLabel($option->value);

  ob_start() ?>
  <div class="mb-3">
    <?php if (!$hideLabel): ?>
    <label for="<?= Html::e($selectId) ?>" class="form-label"><?= Html::e($label ?? FieldMessages::getLabel($name)) ?> <small><?= $required || $disabled ? "*" : "" ?></small></label>
    <?php endif ?>
    <select<?= Html::attributes($selectAttributes) ?>>
      <?php foreach ($options as $option): ?>
      <option<?= Html::attributes(["value" => $option->value, "selected" => $option->value === $selectedValue, "hidden" => $option->disabled]) ?>><?= Html::e($getTitle($option)) ?></option>
      <?php endforeach ?>
    </select>
    <?= InvalidFeedback(FieldMessages::getInvalidFeedback($lang, $required)) ?>
  </div>
  <?php return ob_get_clean();
}
