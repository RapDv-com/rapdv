<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Network;

use RapDv\Server\Request;
use RapDv\System\Console;

final class Network {
  private const CHECK_SERVER_IP_URL = "https://api.ipify.org";
  private const PARAM_PAGE_NUMBER = "page";
  private const PARAM_FILTER = "filter";
  private const LOCAL_ADDRESSES = ["127.0.0.1", "::1", "localhost", "1"];
  private const LOCAL_NETWORK_PREFIX = "192.168.1";
  private const MIN_IP_LENGTH = 7;

  private static ?string $serverPublicIp = null;

  public static function getUserIp(Request $req): ?string {
    $forwardedFor = trim(explode(",", $req->get("x-forwarded-for") ?? "")[0]);
    $ip = $req->get("cf-connecting-ip") ?? ($forwardedFor !== "" ? $forwardedFor : $req->ip);

    $isIpv4MappedAddress = str_contains($ip, ".") && str_contains($ip, ":");
    if ($isIpv4MappedAddress) {
      $ip = substr($ip, strrpos($ip, ":") + 1);
    }

    if (in_array($ip, self::LOCAL_ADDRESSES, true) || str_contains($ip, self::LOCAL_NETWORK_PREFIX)) {
      try {
        return self::getServerPublicIp();
      } catch (\Throwable $error) {
        Console::error("Error on getting user's public IP: " . $error->getMessage());
        return null;
      }
    }

    if (strlen($ip) < self::MIN_IP_LENGTH) {
      return null;
    }
    return $ip;
  }

  public static function getServerPublicIp(): string {
    if (self::$serverPublicIp === null) {
      self::$serverPublicIp = trim(HttpClient::get(self::CHECK_SERVER_IP_URL, ["Accept" => "*/*"])->body);
    }
    return self::$serverPublicIp;
  }

  public static function getParamFromRequest(Request $req, string $param): mixed {
    return $req->body[$param] ?? $req->query[$param] ?? $req->params[$param] ?? null;
  }

  public static function isParamPresentInRequest(Request $req, string $param): bool {
    return array_key_exists($param, $req->body) || array_key_exists($param, $req->query) || array_key_exists($param, $req->params);
  }

  public static function getNumberParamFromRequest(Request $req, string $param): ?int {
    $value = self::getParamFromRequest($req, $param);
    return is_numeric($value) ? (int) $value : null;
  }

  public static function getFilterParamFromRequest(Request $req): string {
    return (string) (self::getParamFromRequest($req, self::PARAM_FILTER) ?? "");
  }

  public static function getPageNumberParamFromRequest(Request $req): ?int {
    return self::getNumberParamFromRequest($req, self::PARAM_PAGE_NUMBER);
  }
}
