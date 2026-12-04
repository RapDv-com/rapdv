<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Links to pages of a list.
 *
 * Required: $req, $itemsCount
 * Optional: $itemsPerPage, $keyPage, $center, $hideIfSinglePage, $class, $removeParams
 *
 * @var \RapDv\View\View $this
 */

use RapDv\Ui\Paginator;

$itemsPerPage ??= Paginator::ITEMS_PER_PAGE;
$keyPage ??= Paginator::KEY_PAGE;
$links = Paginator::getLinks($req, $itemsCount, $itemsPerPage, $keyPage, $removeParams ?? []);
$isSinglePage = Paginator::getTotalPages($itemsCount, $itemsPerPage) <= 1;
?>
<?php if (!$isSinglePage || !($hideIfSinglePage ?? false)): ?>
<ul class="pagination<?= ($center ?? false) ? " justify-content-center" : "" ?><?= isset($class) ? " " . $this->e($class) : "" ?>">
  <?php foreach ($links as $link): ?>
  <li class="page-item<?= $link->spacingClass ?><?= $link->isActive ? " active" : "" ?>"<?= $link->isActive ? " aria-current=\"page\"" : "" ?>>
    <a href="<?= $this->e($link->url) ?>" class="page-link"><?= $link->page ?></a>
  </li>
  <?php endforeach ?>
</ul>
<?php endif ?>
