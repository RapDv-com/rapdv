<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Form with the CSRF token, validation styles and a submit button.
 * Put fields inside, with beginContent() and endContent("rapdv/ui/SubmitForm", [...]).
 *
 * Optional: $content (fields HTML), $title, $submitText, $method (ReqType, default: Post), $name, $action, $class, $center,
 * $disabled, $submitBtnClass, $submitBtnIcon, $hideSubmitButton, $noPjax, $noCsrf, $showActionInFixedPanel,
 * $attributes (other form attributes)
 *
 * PUT, PATCH and DELETE are sent as POST with a "_method" field, because HTML forms support only GET and POST.
 *
 * @var \RapDv\View\View $this
 */

use RapDv\ReqType;

$requestMethod = ($method ?? ReqType::Post)->value;
$isGet = $requestMethod === ReqType::Get->value;
$isMethodOverridden = !$isGet && $requestMethod !== ReqType::Post->value;
$formClass = "needs-validation" . (($noPjax ?? false) ? "" : " pjax");
$wrapperClass = trim((($center ?? false) ? "text-center " : "") . ($class ?? ""));
$buttonClass = "btn btn-md " . ($submitBtnClass ?? "btn-primary") . (($center ?? false) ? " w-100" : "");
$showSubmitButton = !($hideSubmitButton ?? false);
?>
<div<?= $this->attributes(["class" => $wrapperClass !== "" ? $wrapperClass : null]) ?>>
  <?php if (($title ?? "") !== ""): ?>
  <h1 class="h4 mb-4 fw-normal"><?= $this->e($title) ?></h1>
  <?php endif ?>
  <form<?= $this->attributes([
    "name" => $name ?? null,
    "action" => $action ?? null,
    "method" => $isGet ? "get" : "post",
    "class" => $formClass,
    "enctype" => $isGet ? null : "multipart/form-data",
    "novalidate" => true,
    ...($attributes ?? [])
  ]) ?>>
    <?php if (!$isGet && !($noCsrf ?? false)): ?>
    <?= $this->csrfField() ?>
    <?php endif ?>
    <?php if ($isMethodOverridden): ?>
    <input type="hidden" name="_method" value="<?= $this->e($requestMethod) ?>">
    <?php endif ?>
    <?= $content ?? "" ?>
    <?php if ($showSubmitButton): ?>
    <div<?= $this->attributes(["class" => ($showActionInFixedPanel ?? false) ? "rapdv-fixed-panel" : null]) ?>>
      <?php if ($showActionInFixedPanel ?? false): ?><div class="container-max-md"><?php endif ?>
      <button type="submit" class="<?= $this->e($buttonClass) ?>"<?= $this->attributes(["disabled" => $disabled ?? false]) ?>><?= $this->partial("rapdv/ui/InlineIcon", ["src" => $submitBtnIcon ?? null]) ?><?= $this->e($submitText ?? "Submit") ?></button>
      <?php if ($showActionInFixedPanel ?? false): ?></div><?php endif ?>
    </div>
    <?php endif ?>
  </form>
</div>
