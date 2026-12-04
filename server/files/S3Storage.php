<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Files;

use RapDv\System\Env;

/**
 * Stores files in Amazon S3, using the official AWS SDK (install it with: composer require aws/aws-sdk-php)
 */
final class S3Storage {
  private const S3_CLIENT_CLASS = "Aws\\S3\\S3Client";
  private const API_VERSION = "2006-03-01";

  private function __construct(private readonly object $client, private readonly string $bucket) {
  }

  public static function fromEnv(): self {
    if (!class_exists(self::S3_CLIENT_CLASS)) {
      throw new \RuntimeException("Storing files in S3 requires the AWS SDK. Install it with: composer require aws/aws-sdk-php");
    }

    $clientClass = self::S3_CLIENT_CLASS;
    $client = new $clientClass([
      "version" => self::API_VERSION,
      "region" => Env::get("AWS_S3_REGION", ""),
      "credentials" => [
        "key" => Env::get("AWS_S3_ACCESS_KEY_ID", ""),
        "secret" => Env::get("AWS_S3_SECRET_ACCESS_KEY", "")
      ]
    ]);
    return new self($client, (string) Env::get("AWS_S3_BUCKET_NAME", ""));
  }

  public function putObject(string $key, string $content, string $contentType): void {
    $this->client->putObject(["Bucket" => $this->bucket, "Key" => $key, "Body" => $content, "ContentType" => $contentType]);
  }

  public function getObject(string $key): string {
    $result = $this->client->getObject(["Bucket" => $this->bucket, "Key" => $key]);
    return (string) $result["Body"];
  }

  public function deleteObject(string $key): void {
    $this->client->deleteObject(["Bucket" => $this->bucket, "Key" => $key]);
  }
}
