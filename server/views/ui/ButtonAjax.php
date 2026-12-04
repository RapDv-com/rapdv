<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Button sending a command, e.g. deleting an entry. It's a small form, so it works also without JavaScript.
 *
 * Required: $label (text)
 * Optional: $html (HTML used instead of $label), $action (URL, default: current page), $method (ReqType, default: Post),
 * $params (hidden values, e.g. ["id" => $post->id]), $class, $noPjax, $hidden, $attributes (other form attributes)
 *
 * PUT, PATCH and DELETE are sent as POST with a "_method" field, because HTML forms support only GET and POST.
 *
 * @var \RapDv\View\View $this
 */

use RapDv\ReqType;

if ($hidden ?? false) {
  return;
}

$requestMethod = ($method ?? ReqType::Post)->value;
$isGet = $requestMethod === ReqType::Get->value;
$formMethod = $isGet ? "get" : "post";
$formClass = "needs-validation" . (($noPjax ?? false) ? "" : " pjax");
?>
<form<?= $this->attributes(["action" => $action ?? null, "method" => $formMethod, "class" => $formClass, "enctype" => $isGet ? null : "multipart/form-data", "novalidate" => true, ...($attributes ?? [])]) ?>>
  <?php if (!$isGet): ?>
  <?= $this->csrfField() ?>
  <?php endif ?>
  <?php if (!$isGet && $requestMethod !== ReqType::Post->value): ?>
  <input type="hidden" name="_method" value="<?= $this->e($requestMethod) ?>">
  <?php endif ?>
  <?php foreach ($params ?? [] as $paramName => $paramValue): ?>
  <input type="hidden" name="<?= $this->e($paramName) ?>" value="<?= $this->e($paramValue) ?>">
  <?php endforeach ?>
  <button type="submit"<?= $this->attributes(["class" => $class ?? null]) ?>><?= $html ?? $this->e($label ?? "") ?></button>
</form>
