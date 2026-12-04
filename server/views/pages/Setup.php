<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Creates the first admin account, when the app is started for the first time.
 *
 * @var \RapDv\View\View $this
 * @var \RapDv\Server\Request $req
 */
?>
<?php $this->beginContent() ?>
  <?= $this->partial("rapdv/ui/Input", ["type" => "email", "name" => "email", "req" => $req, "required" => true]) ?>
<?= $this->endContent("rapdv/ui/SubmitForm", ["title" => "Create Admin account", "submitText" => "Create Account", "center" => true]) ?>
