<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Messages added with $req->flash(), shown once on the next rendered page.
 *
 * Required: $req
 *
 * @var \RapDv\View\View $this
 * @var \RapDv\Server\Request $req
 */

$alertClasses = ["errors" => "danger", "warning" => "warning", "info" => "info", "success" => "success"];
$messages = $req->getFlashMessages();
?>
<?php foreach ($alertClasses as $type => $alertClass): ?>
<?php if (count($messages[$type] ?? []) > 0): ?>
<div class="alert alert-<?= $alertClass ?> fade show rapdv-flash">
  <div class="rapdv-flash-messages">
    <?php foreach ($messages[$type] as $message): ?>
    <div><?= $this->e($message) ?></div>
    <?php endforeach ?>
  </div>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif ?>
<?php endforeach ?>
