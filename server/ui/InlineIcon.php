<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;

/**
 * Icon from Bootstrap Icons, e.g. "bi bi-rss", or an image URL, e.g. "/client/assets/avatar-default.svg"
 */
function InlineIcon(
  ?string $src,
  ?string $color = null,
  ?string $size = null,
  bool $noMargin = false,
  string $alt = "",
  ?string $class = null
): string {
  if ($src === null || $src === "") {
    return "";
  }

  $isFontIcon = !str_contains($src, "/");
  $styles = array_filter([
    $color !== null ? "color: " . $color : null,
    $size !== null ? ($isFontIcon ? "font-size: " : "height: ") . $size : null
  ]);
  $style = count($styles) > 0 ? implode("; ", $styles) : null;

  if ($isFontIcon) {
    $iconClass = trim($src . " rapdv-font-icon " . ($noMargin ? "rapdv-no-margin " : "") . ($class ?? ""));
    return "<i" . Html::attributes(["class" => $iconClass, "style" => $style]) . "></i>";
  }
  return "<img" . Html::attributes(["src" => $src, "alt" => $alt, "class" => trim("rapdv-icon " . ($class ?? "")), "style" => $style]) . ">";
}
