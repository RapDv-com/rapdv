<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;

/**
 * Link in a NavDropdown
 */
function NavDropdownItem(string $href, string $label, ?string $icon = null, ?string $class = null): string {
  return "<li" . Html::attributes(["class" => $class]) . ">" . Link(href: $href, label: $label, icon: $icon, class: "dropdown-item") . "</li>";
}
