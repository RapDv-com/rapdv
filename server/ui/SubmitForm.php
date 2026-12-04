<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;
use RapDv\ReqType;

/**
 * Form with the CSRF token, validation styles and a submit button, with fields as children
 *
 * PUT, PATCH and DELETE are sent as POST with a "_method" field, because HTML forms support only GET and POST.
 *
 * @param string[] $children HTML of the fields, e.g. [Input(name: "email", type: "email", required: true)]
 * @param array<string, mixed> $attributes Other form attributes
 */
function SubmitForm(
  array $children = [],
  string $title = "",
  string $submitText = "Submit",
  ReqType $method = ReqType::Post,
  ?string $name = null,
  ?string $action = null,
  ?string $class = null,
  bool $center = false,
  bool $disabled = false,
  string $submitBtnClass = "btn-primary",
  ?string $submitBtnIcon = null,
  bool $hideSubmitButton = false,
  bool $noPjax = false,
  bool $noCsrf = false,
  bool $showActionInFixedPanel = false,
  array $attributes = []
): string {
  $isGet = $method === ReqType::Get;
  $isMethodOverridden = !$isGet && $method !== ReqType::Post;
  $wrapperClass = trim(($center ? "text-center " : "") . ($class ?? ""));
  $buttonClass = "btn btn-md " . $submitBtnClass . ($center ? " w-100" : "");
  $formAttributes = [
    "name" => $name,
    "action" => $action,
    "method" => $isGet ? "get" : "post",
    "class" => "needs-validation" . ($noPjax ? "" : " pjax"),
    "enctype" => $isGet ? null : "multipart/form-data",
    "novalidate" => true,
    ...$attributes
  ];

  ob_start() ?>
  <div<?= Html::attributes(["class" => $wrapperClass !== "" ? $wrapperClass : null]) ?>>
    <?php if ($title !== ""): ?>
    <h1 class="h4 mb-4 fw-normal"><?= Html::e($title) ?></h1>
    <?php endif ?>
    <form<?= Html::attributes($formAttributes) ?>>
      <?php if (!$isGet && !$noCsrf): ?>
      <?= CsrfField() ?>
      <?php endif ?>
      <?php if ($isMethodOverridden): ?>
      <input type="hidden" name="_method" value="<?= Html::e($method->value) ?>">
      <?php endif ?>
      <?= implode("\n", $children) ?>
      <?php if (!$hideSubmitButton): ?>
      <div<?= Html::attributes(["class" => $showActionInFixedPanel ? "rapdv-fixed-panel" : null]) ?>>
        <?php if ($showActionInFixedPanel): ?><div class="container-max-md"><?php endif ?>
        <button type="submit" class="<?= Html::e($buttonClass) ?>"<?= Html::attributes(["disabled" => $disabled]) ?>><?= InlineIcon($submitBtnIcon) ?><?= Html::e($submitText) ?></button>
        <?php if ($showActionInFixedPanel): ?></div><?php endif ?>
      </div>
      <?php endif ?>
    </form>
  </div>
  <?php return ob_get_clean();
}
