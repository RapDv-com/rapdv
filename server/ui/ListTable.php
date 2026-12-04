<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;
use RapDv\Text\TextUtils;

/**
 * Table with entries. It's called ListTable, because "list" is reserved in PHP.
 *
 * Each field: ["key" => "user.email", "title" => "Email", "hide" => false, "custom" => fn ($entry, int $index): string => "HTML"]
 * Keys use the dot notation for nested values. Values without "custom" are shown as titles, e.g. "Live", and escaped.
 *
 * @param array<int, array<string, mixed>> $fields
 * @param array<int|string, mixed> $data
 */
function ListTable(array $fields, array $data, bool $hideHeader = false, string $class = ""): string {
  $visibleFields = array_values(array_filter($fields, static fn (array $field): bool => !($field["hide"] ?? false)));
  if (count($visibleFields) === 0) {
    return "";
  }

  $keySeparator = ".";
  $keyToTitle = static fn (string $key): string => (string) TextUtils::toTitleCase(str_replace($keySeparator, " ", $key), true);
  $valueToTitle = static fn (mixed $value): mixed => is_string($value) ? $keyToTitle($value) : $value;
  $getValue = static function (mixed $entry, string $key) use ($keySeparator): mixed {
    $value = $entry;
    foreach (explode($keySeparator, $key) as $keyPart) {
      $value = is_array($value) ? ($value[$keyPart] ?? null) : (is_object($value) ? ($value->{$keyPart} ?? null) : null);
      if ($value === null) {
        return "";
      }
    }
    return $value;
  };

  ob_start() ?>
  <div class="table-responsive">
    <table class="table <?= Html::e($class) ?>">
      <?php if (!$hideHeader): ?>
      <thead>
        <tr>
          <?php foreach ($visibleFields as $field): ?>
          <th scope="col"><?= Html::e($field["title"] ?? $keyToTitle($field["key"])) ?></th>
          <?php endforeach ?>
        </tr>
      </thead>
      <?php endif ?>
      <tbody<?= Html::attributes(["class" => $hideHeader ? null : "table-group-divider"]) ?>>
        <?php foreach (array_values($data) as $rowIndex => $entry): ?>
        <tr>
          <?php foreach ($visibleFields as $field): ?>
          <td><?= isset($field["custom"]) ? $field["custom"]($entry, $rowIndex) : Html::e($valueToTitle($getValue($entry, $field["key"]))) ?></td>
          <?php endforeach ?>
        </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <?php return ob_get_clean();
}
