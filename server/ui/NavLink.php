<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Auth\Auth;
use RapDv\Server\Request;

/**
 * Navigation bar link, marked as active on its page
 *
 * @param string|null $html HTML shown instead of $label
 * @param string[]|null $restrictions Roles allowed to see the link, e.g. [UserRole::Admin]
 */
function NavLink(
  string $href,
  string $label = "",
  ?string $html = null,
  ?string $icon = null,
  ?Request $req = null,
  ?array $restrictions = null,
  ?string $class = null,
  ?string $target = null,
  bool $noNavLinkStyle = false,
  bool $hidden = false
): string {
  if ($hidden || ($restrictions !== null && !Auth::doesUserHaveAccess($req?->user, $restrictions))) {
    return "";
  }

  $withoutSlashes = static fn (string $url): string => str_replace("/", "", trim($url));
  $isActive = $req !== null && $withoutSlashes($req->url) === $withoutSlashes($href);
  $linkClass = trim(($noNavLinkStyle ? "" : "nav-link") . ($isActive ? " active" : "") . " " . ($class ?? ""));
  return "<li class=\"nav-item\">" . Link(href: $href, label: $label, html: $html, icon: $icon, class: $linkClass, target: $target) . "</li>";
}
