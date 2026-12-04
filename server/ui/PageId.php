<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;

/**
 * Hidden page ID. The client runs the page logic registered with the same ID in client/App.js.
 */
function PageId(string $id): string {
  return "<div id=\"pageId\" hidden>" . Html::e($id) . "</div>";
}
