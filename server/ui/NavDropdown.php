<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Auth\Auth;
use RapDv\Html\Html;
use RapDv\Server\Request;

/**
 * Navigation bar dropdown, with NavDropdownItem links as children
 *
 * @param string[] $children HTML of the items, e.g. [NavDropdownItem(href: "/profile", label: "Profile")]
 * @param string[]|null $restrictions Roles allowed to see the dropdown, e.g. [Role::LoggedIn]
 */
function NavDropdown(
  string $title,
  array $children = [],
  ?string $icon = null,
  ?string $iconSize = null,
  ?Request $req = null,
  ?array $restrictions = null,
  string $class = "",
  string $dropdownClass = ""
): string {
  if ($restrictions !== null && !Auth::doesUserHaveAccess($req?->user, $restrictions)) {
    return "";
  }

  ob_start() ?>
  <li class="nav-item dropdown <?= Html::e($class) ?>">
    <a class="nav-link dropdown-toggle rapdv-dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
      <?= InlineIcon(src: $icon, size: $iconSize) ?>
      <?= Html::e($title) ?>
    </a>
    <ul class="dropdown-menu <?= Html::e($dropdownClass) ?>">
      <?= implode("\n", $children) ?>
    </ul>
  </li>
  <?php return ob_get_clean();
}
