<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Auth\Auth;
use RapDv\Html\Html;
use RapDv\Server\Request;

/**
 * Link, which can be shown only to some users
 *
 * @param string|null $html HTML shown instead of $label
 * @param string[]|null $restrictions Roles allowed to see the link, e.g. [Role::LoggedIn]
 * @param array<string, mixed> $attributes Other HTML attributes
 */
function Link(
  string $href,
  string $label = "",
  ?string $html = null,
  ?string $icon = null,
  ?Request $req = null,
  ?array $restrictions = null,
  ?string $class = null,
  ?string $target = null,
  array $attributes = []
): string {
  if ($restrictions !== null && !Auth::doesUserHaveAccess($req?->user, $restrictions)) {
    return "";
  }

  $linkAttributes = Html::attributes(["href" => $href, "class" => $class, "target" => $target, ...$attributes]);
  return "<a" . $linkAttributes . ">" . InlineIcon($icon) . ($html ?? Html::e($label)) . "</a>";
}
