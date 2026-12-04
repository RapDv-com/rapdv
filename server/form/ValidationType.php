<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

enum ValidationType {
  case TypeEmail;
  case TypeNumber;
  case TypeUrl;
  case Required;
  case MaxLength;
  case MinLength;
  case EqualTo;
  case Exactly;
  case Pattern;
  case Min;
  case Max;
  case Step;
}
