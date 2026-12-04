<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Table with entries
 *
 * Required: $fields, $data
 * Each field: ["key" => "user.email", "title" => "Email", "hide" => false, "custom" => fn ($entry, int $index): string => "HTML"]
 * Keys use the dot notation for nested values. Values without "custom" are shown as titles, e.g. "Live", and escaped.
 * Optional: $hideHeader, $class
 *
 * @var \RapDv\View\View $this
 */

use RapDv\Text\TextUtils;

$visibleFields = array_values(array_filter($fields, static fn (array $field): bool => !($field["hide"] ?? false)));
if (count($visibleFields) === 0) {
  return;
}

$keyToTitle = static fn (string $key): string => (string) TextUtils::toTitleCase(str_replace(".", " ", $key), true);
$valueToTitle = static fn (mixed $value): mixed => is_string($value) ? $keyToTitle($value) : $value;
$getValue = static function (mixed $entry, string $key): mixed {
  $value = $entry;
  foreach (explode(".", $key) as $keyPart) {
    $value = is_array($value) ? ($value[$keyPart] ?? null) : (is_object($value) ? ($value->{$keyPart} ?? null) : null);
    if ($value === null) {
      return "";
    }
  }
  return $value;
};
?>
<div class="table-responsive">
  <table class="table <?= $this->e($class ?? "") ?>">
    <?php if (!($hideHeader ?? false)): ?>
    <thead>
      <tr>
        <?php foreach ($visibleFields as $field): ?>
        <th scope="col"><?= $this->e($field["title"] ?? $keyToTitle($field["key"])) ?></th>
        <?php endforeach ?>
      </tr>
    </thead>
    <?php endif ?>
    <tbody<?= $this->attributes(["class" => ($hideHeader ?? false) ? null : "table-group-divider"]) ?>>
      <?php foreach (array_values($data) as $rowIndex => $entry): ?>
      <tr>
        <?php foreach ($visibleFields as $field): ?>
        <td><?= isset($field["custom"]) ? $field["custom"]($entry, $rowIndex) : $this->e($valueToTitle($getValue($entry, $field["key"]))) ?></td>
        <?php endforeach ?>
      </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
