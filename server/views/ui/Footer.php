<?php

// Copyright (C) Konrad Gadzinowski

/**
 * Page footer. Put links inside, with beginContent() and endContent("rapdv/ui/Footer", [...]).
 *
 * Optional: $content (HTML), $class, $hideRapDvInfo
 *
 * @var \RapDv\View\View $this
 */
?>
<footer<?= $this->attributes(["class" => $class ?? null]) ?>>
  <?= $content ?? "" ?>
  <?php if (!($hideRapDvInfo ?? false)): ?>
  <a class="rapdv-footer-info" href="https://rapdv.com">Built with ⚡️RapDv</a>
  <?php endif ?>
</footer>
