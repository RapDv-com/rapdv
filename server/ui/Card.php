<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;

/**
 * Card with an optional icon, title and description, with other elements as children. With $href, the whole card is a link.
 *
 * @param string[] $children HTML of the card content
 * @param string|null $title HTML, escape user data with Html::e()
 * @param string|null $description HTML, escape user data with Html::e()
 * @param string|null $style Inline CSS
 */
function Card(
  array $children = [],
  ?string $icon = null,
  ?string $title = null,
  ?string $description = null,
  bool $hideOverflow = false,
  ?string $href = null,
  ?string $class = null,
  bool $noPadding = false,
  bool $noMargin = false,
  ?string $style = null
): string {
  $cardClass = trim("card " . ($noMargin ? "" : "mb-3 ") . ($class ?? "") . ($hideOverflow ? " hide-overflow" : ""));

  ob_start() ?>
  <div class="card-body"<?= Html::attributes(["style" => $noPadding ? "padding: 0" : null]) ?>>
    <?php if (($title ?? "") !== ""): ?>
    <h5 class="card-title"><?= InlineIcon($icon) ?><?= $title ?></h5>
    <?php endif ?>
    <?php if (($description ?? "") !== ""): ?>
    <p class="card-text"><?= $description ?></p>
    <?php endif ?>
    <?= implode("\n", $children) ?>
  </div>
  <?php $content = ob_get_clean();

  if ($href !== null) {
    return "<a" . Html::attributes(["class" => $cardClass . " text-decoration-none rapdv-card-link", "href" => $href, "style" => $style]) . ">" . $content . "</a>";
  }
  return "<div" . Html::attributes(["class" => $cardClass, "style" => $style]) . ">" . $content . "</div>";
}
