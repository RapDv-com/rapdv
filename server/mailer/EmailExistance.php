<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Mailer;

enum EmailExistance: string {
  case Exists = "exists";
  case DoesntExist = "doesntExist";
  case NotSure = "notSure";
}
