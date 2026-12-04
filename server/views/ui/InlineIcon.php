<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Icon from Bootstrap Icons, e.g. "bi bi-rss", or an image URL, e.g. "/client/assets/avatar-default.svg"
 *
 * Required: $src
 * Optional: $color, $size (e.g. "24px"), $noMargin, $alt, $class
 *
 * @var \RapDv\View\View $this
 */

if (($src ?? "") === "") {
  return;
}

$isFontIcon = !str_contains($src, "/");
$styles = array_filter([
  isset($color) ? "color: " . $color : null,
  isset($size) ? ($isFontIcon ? "font-size: " : "height: ") . $size : null
]);
$style = count($styles) > 0 ? implode("; ", $styles) : null;
?>
<?php if ($isFontIcon): ?>
<i<?= $this->attributes(["class" => trim($src . " rapdv-font-icon " . (($noMargin ?? false) ? "rapdv-no-margin " : "") . ($class ?? "")), "style" => $style]) ?>></i>
<?php else: ?>
<img<?= $this->attributes(["src" => $src, "alt" => $alt ?? "", "class" => trim("rapdv-icon " . ($class ?? "")), "style" => $style]) ?>>
<?php endif ?>
