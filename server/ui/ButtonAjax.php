<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;
use RapDv\ReqType;

/**
 * Button sending a command, e.g. deleting an entry. It's a small form, so it works also without JavaScript.
 *
 * PUT, PATCH and DELETE are sent as POST with a "_method" field, because HTML forms support only GET and POST.
 *
 * @param string|null $html HTML shown instead of $label
 * @param string|null $action URL, by default the current page
 * @param array<string, mixed> $params Hidden values, e.g. ["id" => $post->id]
 * @param array<string, mixed> $attributes Other form attributes
 */
function ButtonAjax(
  string $label = "",
  ?string $html = null,
  ?string $action = null,
  ReqType $method = ReqType::Post,
  array $params = [],
  ?string $class = null,
  bool $noPjax = false,
  bool $hidden = false,
  array $attributes = []
): string {
  if ($hidden) {
    return "";
  }

  $isGet = $method === ReqType::Get;
  $formAttributes = [
    "action" => $action,
    "method" => $isGet ? "get" : "post",
    "class" => "needs-validation" . ($noPjax ? "" : " pjax"),
    "enctype" => $isGet ? null : "multipart/form-data",
    "novalidate" => true,
    ...$attributes
  ];

  ob_start() ?>
  <form<?= Html::attributes($formAttributes) ?>>
    <?php if (!$isGet): ?>
    <?= CsrfField() ?>
    <?php endif ?>
    <?php if (!$isGet && $method !== ReqType::Post): ?>
    <input type="hidden" name="_method" value="<?= Html::e($method->value) ?>">
    <?php endif ?>
    <?php foreach ($params as $paramName => $paramValue): ?>
    <input type="hidden" name="<?= Html::e($paramName) ?>" value="<?= Html::e($paramValue) ?>">
    <?php endforeach ?>
    <button type="submit"<?= Html::attributes(["class" => $class]) ?>><?= $html ?? Html::e($label) ?></button>
  </form>
  <?php return ob_get_clean();
}
