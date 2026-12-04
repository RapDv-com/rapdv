<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Link, which can be shown only to some users
 *
 * Required: $href, $label (text)
 * Optional: $html (HTML used instead of $label), $icon, $req and $restrictions (e.g. [Role::LoggedIn]), $class, $target,
 * $attributes (other HTML attributes)
 *
 * @var \RapDv\View\View $this
 */

use RapDv\Auth\Auth;

if (isset($restrictions) && !Auth::doesUserHaveAccess($req?->user ?? null, $restrictions)) {
  return;
}
?>
<a<?= $this->attributes(["href" => $href, "class" => $class ?? null, "target" => $target ?? null, ...($attributes ?? [])]) ?>><?= $this->partial("rapdv/ui/InlineIcon", ["src" => $icon ?? null]) ?><?= $html ?? $this->e($label ?? "") ?></a>
