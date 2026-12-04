<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;
use RapDv\Server\Request;

/**
 * Messages added with $req->flash(), shown once on the next rendered page
 */
function FlashMessages(Request $req): string {
  $alertClasses = ["errors" => "danger", "warning" => "warning", "info" => "info", "success" => "success"];
  $messages = $req->getFlashMessages();

  ob_start() ?>
  <?php foreach ($alertClasses as $type => $alertClass): ?>
  <?php if (count($messages[$type] ?? []) > 0): ?>
  <div class="alert alert-<?= $alertClass ?> fade show rapdv-flash">
    <div class="rapdv-flash-messages">
      <?php foreach ($messages[$type] as $message): ?>
      <div><?= Html::e($message) ?></div>
      <?php endforeach ?>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
  <?php endif ?>
  <?php endforeach ?>
  <?php return ob_get_clean();
}
