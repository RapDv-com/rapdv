<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

final class UserRole {
  public const User = "User";
  public const Admin = "Admin";

  /** @var string[] */
  private static array $customRoles = [];

  /**
   * @param string[] $customRoles
   */
  public static function setCustomRoles(array $customRoles): void {
    self::$customRoles = $customRoles;
  }

  /**
   * Built-in and app specific roles
   *
   * @return string[]
   */
  public static function getAll(): array {
    return array_values(array_unique([self::User, self::Admin, ...self::$customRoles]));
  }
}
