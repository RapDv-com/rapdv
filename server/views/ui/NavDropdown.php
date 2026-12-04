<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Navigation bar dropdown
 *
 * Required: $title, $items (e.g. [["href" => "/profile", "label" => "Profile", "icon" => "bi bi-person"]])
 * Optional: $icon, $iconSize, $req, $restrictions, $class, $dropdownClass
 *
 * @var \RapDv\View\View $this
 */

use RapDv\Auth\Auth;

if (isset($restrictions) && !Auth::doesUserHaveAccess($req?->user ?? null, $restrictions)) {
  return;
}
?>
<li class="nav-item dropdown <?= $this->e($class ?? "") ?>">
  <a class="nav-link dropdown-toggle rapdv-dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
    <?= $this->partial("rapdv/ui/InlineIcon", ["src" => $icon ?? null, "size" => $iconSize ?? null]) ?>
    <?= $this->e($title) ?>
  </a>
  <ul class="dropdown-menu <?= $this->e($dropdownClass ?? "") ?>">
    <?php foreach ($items as $item): ?>
    <li<?= $this->attributes(["class" => $item["class"] ?? null]) ?>><?= $this->partial("rapdv/ui/Link", [
      "href" => $item["href"],
      "label" => $item["label"],
      "icon" => $item["icon"] ?? null,
      "class" => "dropdown-item"
    ]) ?></li>
    <?php endforeach ?>
  </ul>
</li>
