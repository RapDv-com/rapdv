<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;
use RapDv\Server\Request;

/**
 * Links to pages of a list. Paginator calculates which entries are on the current page.
 *
 * @param string[] $removeParams Query parameters removed from links
 */
function Pagination(
  Request $req,
  int $itemsCount,
  int $itemsPerPage = Paginator::ITEMS_PER_PAGE,
  string $keyPage = Paginator::KEY_PAGE,
  bool $center = false,
  bool $hideIfSinglePage = false,
  ?string $class = null,
  array $removeParams = []
): string {
  if ($hideIfSinglePage && Paginator::getTotalPages($itemsCount, $itemsPerPage) <= 1) {
    return "";
  }
  $links = Paginator::getLinks($req, $itemsCount, $itemsPerPage, $keyPage, $removeParams);
  $listClass = trim("pagination " . ($center ? "justify-content-center " : "") . ($class ?? ""));

  ob_start() ?>
  <ul class="<?= Html::e($listClass) ?>">
    <?php foreach ($links as $link): ?>
    <li class="page-item<?= $link->spacingClass ?><?= $link->isActive ? " active" : "" ?>"<?= $link->isActive ? " aria-current=\"page\"" : "" ?>>
      <a href="<?= Html::e($link->url) ?>" class="page-link"><?= $link->page ?></a>
    </li>
    <?php endforeach ?>
  </ul>
  <?php return ob_get_clean();
}
