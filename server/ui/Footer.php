<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;

/**
 * Page footer, with links as children
 *
 * @param string[] $children HTML of the footer content
 */
function Footer(array $children = [], ?string $class = null, bool $hideRapDvInfo = false): string {
  ob_start() ?>
  <footer<?= Html::attributes(["class" => $class]) ?>>
    <?= implode("\n", $children) ?>
    <?php if (!$hideRapDvInfo): ?>
    <a class="rapdv-footer-info" href="https://rapdv.com">Built with ⚡️RapDv</a>
    <?php endif ?>
  </footer>
  <?php return ob_get_clean();
}
