<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Text;

final class Random {
  private const CHARACTERS = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789";
  private const PASSWORD_CHARACTERS = "abcdefghijklmnopqrstuvwxyz0123456789";
  private const DEFAULT_LENGTH = 8;
  private const PASSWORD_LENGTH = 8;
  private const UUID_BYTES = 16;
  private const UUID_VERSION_4 = 0x40;
  private const UUID_VARIANT_RFC = 0x80;

  public static function generateRandomString(int $randomTextLength = self::DEFAULT_LENGTH): string {
    return self::generateFromCharacters(self::CHARACTERS, max($randomTextLength, 1));
  }

  public static function generateRandomPassword(): string {
    return self::generateFromCharacters(self::PASSWORD_CHARACTERS, self::PASSWORD_LENGTH);
  }

  public static function generateUuid(): string {
    $bytes = random_bytes(self::UUID_BYTES);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | self::UUID_VERSION_4);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | self::UUID_VARIANT_RFC);
    return vsprintf("%s%s-%s-%s-%s-%s%s%s", str_split(bin2hex($bytes), 4));
  }

  private static function generateFromCharacters(string $characters, int $length): string {
    $text = "";
    $lastIndex = strlen($characters) - 1;
    for ($index = 0; $index < $length; $index++) {
      $text .= $characters[random_int(0, $lastIndex)];
    }
    return $text;
  }
}
