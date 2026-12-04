<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

final class LogType {
  public const EmailSent = "EmailSent";
  public const Error = "Error";
  public const RecurringJobStarted = "RecurringJobStarted";
}
