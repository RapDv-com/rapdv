<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;

/**
 * Navigation bar, with links as children
 *
 * @param string[] $children HTML of the links
 * @param string|null $customBrand HTML shown instead of the app name
 */
function Nav(
  string $appName,
  array $children = [],
  string $href = "/",
  bool $showIcon = false,
  string $icon = "/client/assets/favicon.svg",
  string $class = "bg-light",
  bool $hideNav = false,
  ?string $customBrand = null
): string {
  ob_start() ?>
  <nav class="navbar navbar-expand-lg <?= Html::e($class) ?>">
    <div class="container-fluid">
      <?php if ($customBrand !== null): ?>
      <?= $customBrand ?>
      <?php else: ?>
      <a class="navbar-brand rapdv-navbar-brand" href="<?= Html::e($href) ?>">
        <?php if ($showIcon): ?><img class="rapdv-app-icon" src="<?= Html::e($icon) ?>" alt="<?= Html::e($appName) ?> icon"><?php endif ?>
        <?= Html::e($appName) ?>
      </a>
      <?php endif ?>
      <?php if (!$hideNav): ?>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <?= implode("\n", $children) ?>
      </div>
      <?php endif ?>
    </div>
  </nav>
  <?php return ob_get_clean();
}
