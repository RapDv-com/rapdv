<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Server\Csrf;

/**
 * Hidden input with the CSRF token, needed by every form sending data. SubmitForm and ButtonAjax add it for you.
 */
function CsrfField(): string {
  return "<input type=\"hidden\" name=\"" . Csrf::FIELD_NAME . "\" value=\"" . Csrf::PLACEHOLDER . "\">";
}
