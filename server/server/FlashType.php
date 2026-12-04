<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

enum FlashType: string {
  case Info = "info";
  case Success = "success";
  case Warning = "warning";
  case Errors = "errors";
}
