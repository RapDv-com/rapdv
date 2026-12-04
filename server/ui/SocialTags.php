<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;

/**
 * Open Graph and Twitter tags, used when a page is shared on social media. Add it in the <head> of the app layout.
 *
 * @param string|null $twitterTag e.g. "@rapdv"
 */
function SocialTags(string $url, string $siteName, string $title, string $description, string $imageUrl, ?string $twitterTag = null): string {
  ob_start() ?>
  <meta property="og:title" content="<?= Html::e($title) ?>">
  <meta property="og:url" content="<?= Html::e($url) ?>">
  <meta property="og:site_name" content="<?= Html::e($siteName) ?>">
  <meta property="og:description" content="<?= Html::e($description) ?>">
  <meta property="og:image" content="<?= Html::e($imageUrl) ?>">
  <meta property="og:type" content="website">

  <meta name="twitter:card" content="summary_large_image">
  <?php if ($twitterTag !== null): ?>
  <meta name="twitter:site" content="<?= Html::e($twitterTag) ?>">
  <meta name="twitter:creator" content="<?= Html::e($twitterTag) ?>">
  <?php endif ?>
  <meta name="twitter:title" content="<?= Html::e($title) ?>">
  <meta name="twitter:description" content="<?= Html::e($description) ?>">
  <meta name="twitter:image:src" content="<?= Html::e($imageUrl) ?>">
  <meta name="twitter:url" content="<?= Html::e($url) ?>">
  <?php return ob_get_clean();
}
