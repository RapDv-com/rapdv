<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;
use RapDv\Server\ClientFiles;

/**
 * Framework styles and libraries: Bootstrap, Bootstrap Icons, NProgress and Pjax. Add it in the <head> of the app layout.
 */
function ClientLibraries(string $clientFilesId): string {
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

  ob_start() ?>
  <?php foreach ($styles as $style): ?>
  <link rel="stylesheet" href="<?= Html::e(ClientFiles::url($frameworkClient . "/" . $style, $clientFilesId)) ?>">
  <?php endforeach ?>
  <?php foreach ($scripts as $script): ?>
  <script src="<?= Html::e(ClientFiles::url($frameworkClient . "/" . $script, $clientFilesId)) ?>" defer></script>
  <?php endforeach ?>
  <?php return ob_get_clean();
}
