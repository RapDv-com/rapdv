<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Network;

/**
 * Simple HTTP client based on cURL
 */
final class HttpClient {
  private const TIMEOUT_SECONDS = 30;
  private const MAX_REDIRECTS = 5;

  /**
   * @param array<string, string> $headers
   */
  public static function get(string $url, array $headers = []): HttpResponse {
    return self::request("GET", $url, null, $headers);
  }

  /**
   * Sends form fields, e.g. ["secret" => $key, "response" => $token]
   *
   * @param array<string, mixed> $fields
   * @param array<string, string> $headers
   */
  public static function postForm(string $url, array $fields, array $headers = []): HttpResponse {
    return self::request("POST", $url, http_build_query($fields), [...$headers, "Content-Type" => "application/x-www-form-urlencoded"]);
  }

  /**
   * @param array<mixed> $data
   * @param array<string, string> $headers
   */
  public static function postJson(string $url, array $data, array $headers = []): HttpResponse {
    return self::request("POST", $url, (string) json_encode($data), [...$headers, "Content-Type" => "application/json"]);
  }

  /**
   * @param array<string, string> $headers
   */
  public static function request(string $method, string $url, ?string $body = null, array $headers = []): HttpResponse {
    $curl = curl_init($url);
    if ($curl === false) {
      throw new \RuntimeException("Couldn't initialize HTTP request to: " . $url);
    }

    $responseHeaders = [];
    $headerLines = [];
    foreach ($headers as $name => $value) {
      $headerLines[] = $name . ": " . $value;
    }

    curl_setopt_array($curl, [
      CURLOPT_CUSTOMREQUEST => $method,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_MAXREDIRS => self::MAX_REDIRECTS,
      CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
      CURLOPT_HTTPHEADER => $headerLines,
      CURLOPT_HEADERFUNCTION => static function ($curlHandle, string $line) use (&$responseHeaders): int {
        $separatorPosition = strpos($line, ":");
        if ($separatorPosition !== false) {
          $responseHeaders[strtolower(trim(substr($line, 0, $separatorPosition)))] = trim(substr($line, $separatorPosition + 1));
        }
        return strlen($line);
      }
    ]);
    if ($body !== null) {
      curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
    }

    $responseBody = curl_exec($curl);
    if ($responseBody === false) {
      $error = curl_error($curl);
      curl_close($curl);
      throw new \RuntimeException("HTTP request to " . $url . " failed. " . $error);
    }

    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    return new HttpResponse($status, (string) $responseBody, $responseHeaders);
  }
}
