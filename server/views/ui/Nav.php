<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Navigation bar. Put links inside, with beginContent() and endContent("rapdv/ui/Nav", [...]).
 *
 * Required: $appName
 * Optional: $content (links HTML), $href, $showIcon, $icon, $class (default: "bg-light"), $hideNav, $customBrand (HTML)
 *
 * @var \RapDv\View\View $this
 */

$iconSrc = $icon ?? "/client/assets/favicon.svg";
?>
<nav class="navbar navbar-expand-lg <?= $this->e($class ?? "bg-light") ?>">
  <div class="container-fluid">
    <?php if (isset($customBrand)): ?>
    <?= $customBrand ?>
    <?php else: ?>
    <a class="navbar-brand rapdv-navbar-brand" href="<?= $this->e($href ?? "/") ?>">
      <?php if ($showIcon ?? false): ?><img class="rapdv-app-icon" src="<?= $this->e($iconSrc) ?>" alt="<?= $this->e($appName) ?> icon"><?php endif ?>
      <?= $this->e($appName) ?>
    </a>
    <?php endif ?>
    <?php if (!($hideNav ?? false)): ?>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <?= $content ?? "" ?>
    </div>
    <?php endif ?>
  </div>
</nav>
