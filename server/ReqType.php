<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv;

enum ReqType: string {
  case Get = "GET";
  case Post = "POST";
  case Put = "PUT";
  case Patch = "PATCH";
  case Delete = "DELETE";
}
