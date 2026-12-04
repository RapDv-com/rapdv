<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Navigation bar link, marked as active on its page
 *
 * Required: $href, $label (text)
 * Optional: $html (HTML used instead of $label), $icon, $req, $restrictions (e.g. [UserRole::Admin]), $class, $target,
 * $noNavLinkStyle, $hidden
 *
 * @var \RapDv\View\View $this
 */

use RapDv\Auth\Auth;

if (($hidden ?? false) || (isset($restrictions) && !Auth::doesUserHaveAccess($req?->user ?? null, $restrictions))) {
  return;
}

$formatUrl = static fn (string $url): string => str_replace("/", "", trim($url));
$isActive = isset($req) && $formatUrl($req->url) === $formatUrl($href);
$linkClass = trim((($noNavLinkStyle ?? false) ? "" : "nav-link") . ($isActive ? " active" : "") . " " . ($class ?? ""));
?>
<li class="nav-item"><?= $this->partial("rapdv/ui/Link", [
  "href" => $href,
  "label" => $label ?? "",
  "html" => $html ?? null,
  "icon" => $icon ?? null,
  "class" => $linkClass,
  "target" => $target ?? null
]) ?></li>
