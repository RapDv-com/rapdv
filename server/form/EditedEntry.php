<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

use RapDv\Database\RapDvBaseEntity;

final class EditedEntry {
  public function __construct(public readonly bool $isNew, public readonly ?RapDvBaseEntity $entry) {
  }
}
