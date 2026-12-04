<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Framework styles and libraries: Bootstrap, Bootstrap Icons, NProgress and Pjax. Add it in the <head> of the app layout.
 *
 * Required: $clientFilesId
 *
 * @var \RapDv\View\View $this
 */

use RapDv\Server\ClientFiles;

$frameworkClient = ClientFiles::getFrameworkClientFolder();
$styles = [
  "libs/bootstrap/bootstrap.min.css",
  "libs/bootstrap-icons/bootstrap-icons.min.css",
  "libs/nprogress/nprogress.css",
  "app/styles/main.css",
  "app/styles/sizing.css",
  "app/styles/components.css"
];
$scripts = [
  "libs/bootstrap/bootstrap.bundle.min.js",
  "libs/nprogress/nprogress.js",
  "libs/pjax/pjax.min.js"
];
?>
<?php foreach ($styles as $style): ?>
<link rel="stylesheet" href="<?= $this->e(ClientFiles::url($frameworkClient . "/" . $style, $clientFilesId)) ?>">
<?php endforeach ?>
<?php foreach ($scripts as $script): ?>
<script src="<?= $this->e(ClientFiles::url($frameworkClient . "/" . $script, $clientFilesId)) ?>" defer></script>
<?php endforeach ?>
