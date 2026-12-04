<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Html\Html;

/**
 * Validation hints of a form field, shown by Bootstrap when the field is invalid
 *
 * @param string[] $messages e.g. from FieldMessages::getInvalidFeedback()
 */
function InvalidFeedback(array $messages): string {
  $html = "";
  foreach ($messages as $message) {
    $html .= "<div>" . Html::e($message) . "</div>";
  }
  return "<div class=\"invalid-feedback\">" . $html . "</div>";
}
