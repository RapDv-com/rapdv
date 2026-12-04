<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Network;

final class HttpStatus {
  public const ACCEPTED = 202;
  public const BAD_GATEWAY = 502;
  public const BAD_REQUEST = 400;
  public const CONFLICT = 409;
  public const CONTINUE = 100;
  public const CREATED = 201;
  public const EXPECTATION_FAILED = 417;
  public const FAILED_DEPENDENCY = 424;
  public const FORBIDDEN = 403;
  public const GATEWAY_TIMEOUT = 504;
  public const GONE = 410;
  public const HTTP_VERSION_NOT_SUPPORTED = 505;
  public const INSUFFICIENT_SPACE_ON_RESOURCE = 419;
  public const INSUFFICIENT_STORAGE = 507;
  public const INTERNAL_SERVER_ERROR = 500;
  public const LENGTH_REQUIRED = 411;
  public const LOCKED = 423;
  public const METHOD_FAILURE = 420;
  public const METHOD_NOT_ALLOWED = 405;
  public const MOVED_PERMANENTLY = 301;
  public const MOVED_TEMPORARILY = 302;
  public const MULTI_STATUS = 207;
  public const MULTIPLE_CHOICES = 300;
  public const NETWORK_AUTHENTICATION_REQUIRED = 511;
  public const NO_CONTENT = 204;
  public const NON_AUTHORITATIVE_INFORMATION = 203;
  public const NOT_ACCEPTABLE = 406;
  public const NOT_FOUND = 404;
  public const NOT_IMPLEMENTED = 501;
  public const NOT_MODIFIED = 304;
  public const OK = 200;
  public const PARTIAL_CONTENT = 206;
  public const PAYMENT_REQUIRED = 402;
  public const PERMANENT_REDIRECT = 308;
  public const PRECONDITION_FAILED = 412;
  public const PRECONDITION_REQUIRED = 428;
  public const PROCESSING = 102;
  public const PROXY_AUTHENTICATION_REQUIRED = 407;
  public const REQUEST_HEADER_FIELDS_TOO_LARGE = 431;
  public const REQUEST_TIMEOUT = 408;
  public const REQUEST_TOO_LONG = 413;
  public const REQUEST_URI_TOO_LONG = 414;
  public const REQUESTED_RANGE_NOT_SATISFIABLE = 416;
  public const RESET_CONTENT = 205;
  public const SEE_OTHER = 303;
  public const SERVICE_UNAVAILABLE = 503;
  public const SWITCHING_PROTOCOLS = 101;
  public const TEMPORARY_REDIRECT = 307;
  public const TOO_MANY_REQUESTS = 429;
  public const UNAUTHORIZED = 401;
  public const UNPROCESSABLE_ENTITY = 422;
  public const UNSUPPORTED_MEDIA_TYPE = 415;
  public const USE_PROXY = 305;
}
