<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RapDv\System\Console;
use RapDv\System\Env;

/**
 * @property ?string $email
 * @property bool $emailVerified
 * @property ?string $emailVerificationCode
 * @property ?Carbon $verificationCodeEmailSentDate
 * @property ?string $password
 * @property int $failedLoginAttempts
 * @property ?Carbon $lastFailedLoginAttempt
 * @property array<int, array{id: string, name: string}> $loginProviders
 * @property ?string $firstName
 * @property ?string $lastName
 * @property ?string $photoId
 * @property string $status
 * @property ?string $notes
 * @property string $role
 * @property-read ?ImageFile $photo
 */
class User extends RapDvBaseEntity {
  public const FOREIGN_KEYS = ["photoId" => ImageFile::class];
  public const DEFAULT_PHOTO_URL = "/client/assets/avatar-default.svg";
  private const GIVE_TIME_TO_VERIFY_SECONDS = 7200; // 2h
  private const PASSWORD_HASH_COST = 10;
  private const STATUS_ALL = "all";

  protected $table = "users";

  protected $hidden = ["password", "emailVerificationCode"];

  protected $attributes = [
    "emailVerified" => false,
    "failedLoginAttempts" => 0,
    "loginProviders" => "[]",
    "status" => UserStatus::Live,
    "role" => UserRole::User
  ];

  protected $casts = [
    "emailVerified" => "boolean",
    "failedLoginAttempts" => "integer",
    "loginProviders" => "array",
    "verificationCodeEmailSentDate" => "datetime",
    "lastFailedLoginAttempt" => "datetime"
  ];

  protected static function booted(): void {
    static::saving(static function (User $user): void {
      $isPasswordChanged = $user->isDirty("password") && $user->password !== null && $user->password !== "";
      if ($isPasswordChanged && password_get_info($user->password)["algo"] === null) {
        $user->password = password_hash($user->password, PASSWORD_BCRYPT, ["cost" => self::PASSWORD_HASH_COST]);
      }
    });
  }

  /**
   * @return BelongsTo<ImageFile, User>
   */
  public function photo(): BelongsTo {
    return $this->belongsTo(ImageFile::class, "photoId");
  }

  public static function createUserForAuthEmail(
    string $email,
    bool $emailVerified,
    string $password,
    string $firstName,
    string $lastName,
    string $role,
    string $status,
    string $notes
  ): self {
    return self::createUser([
      "email" => $email,
      "emailVerified" => $emailVerified,
      "password" => $password,
      "firstName" => $firstName,
      "lastName" => $lastName,
      "role" => $role,
      "status" => $status,
      "notes" => $notes
    ]);
  }

  public static function createUserForAuthEmailCodes(
    string $email,
    bool $emailVerified,
    string $firstName,
    string $lastName,
    string $role,
    string $status,
    string $notes
  ): self {
    return self::createUser([
      "email" => $email,
      "emailVerified" => $emailVerified,
      "firstName" => $firstName,
      "lastName" => $lastName,
      "role" => $role,
      "status" => $status,
      "notes" => $notes
    ]);
  }

  public static function findUserByEmail(?string $email): ?self {
    if ($email === null || $email === "") {
      return null;
    }
    return self::query()->where("email", $email)->oldest(self::CREATED_AT)->first();
  }

  public static function findUserById(mixed $id): ?self {
    return self::findById($id);
  }

  /**
   * @return Collection<int, User>
   */
  public static function findUsers(?string $filter = null, ?string $status = null, ?int $fromPosition = null, ?int $usersMax = null, ?string $userRole = null): Collection {
    $query = self::filter($filter, $status, $userRole)->latest(self::CREATED_AT);
    if ($fromPosition !== null && $fromPosition > 0) {
      $query->skip($fromPosition);
    }
    if ($usersMax !== null && $usersMax > 0) {
      $query->take($usersMax);
    }
    return $query->get();
  }

  public static function getAllUsersCount(?string $filter = null, ?string $status = null, ?string $userRole = null): int {
    return self::filter($filter, $status, $userRole)->count();
  }

  /**
   * @return Collection<int, User>
   */
  public static function findUsersByStatus(int $fromPosition, int $usersMax, string $status, bool $newestFirst = true): Collection {
    return self::query()
      ->where("status", $status)
      ->orderBy(self::CREATED_AT, $newestFirst ? "desc" : "asc")
      ->skip($fromPosition)
      ->take($usersMax)
      ->get();
  }

  /**
   * @return Collection<int, User>
   */
  public static function findAllUsersByRole(string $userRole): Collection {
    return self::query()->where("role", $userRole)->latest(self::CREATED_AT)->get();
  }

  /**
   * @return Collection<int, User>
   */
  public static function findAllValidAdmins(): Collection {
    return self::findUsers(null, UserStatus::Live, null, null, UserRole::Admin);
  }

  public function getFullName(): string {
    return trim(($this->firstName ?? "") . " " . ($this->lastName ?? ""));
  }

  public function comparePassword(string $candidatePassword): bool {
    return $this->password !== null && password_verify($candidatePassword, $this->password);
  }

  public function isBanned(): bool {
    return $this->status === UserStatus::Banned;
  }

  public function isLive(): bool {
    return $this->status === UserStatus::Live;
  }

  public function isUser(): bool {
    return $this->role === UserRole::User;
  }

  public function isAdmin(): bool {
    return $this->role === UserRole::Admin;
  }

  public function isEmailVerified(): bool {
    if ($this->emailVerified) {
      return true;
    }
    $registeredAt = $this->createdAt?->getTimestamp() ?? 0;
    return time() - $registeredAt <= self::GIVE_TIME_TO_VERIFY_SECONDS;
  }

  public function getPhotoSrc(): ?string {
    return ImageFile::getImageUrl($this->photoId, self::DEFAULT_PHOTO_URL);
  }

  public function setPhotoFromUrl(string $pictureUrl): void {
    try {
      $storageType = Env::isTrue("STORE_USER_PHOTOS_IN_S3") ? FileStorageType::S3 : FileStorageType::Database;
      $this->photoId = ImageFile::createImageFromUrl($pictureUrl, $storageType)->id;
    } catch (\Throwable $error) {
      Console::error("Couldn't save profile photo from URL. " . $error->getMessage());
    }
  }

  public function addProvider(string $id, string $provider): void {
    $providers = $this->loginProviders ?? [];
    foreach ($providers as $existingProvider) {
      if (($existingProvider["name"] ?? null) === $provider) {
        return;
      }
    }
    $providers[] = ["id" => $id, "name" => $provider];
    $this->loginProviders = $providers;
  }

  public function getStatusBadge(): string {
    return match ($this->status) {
      UserStatus::Live => "success",
      UserStatus::Banned => "danger",
      default => "warning"
    };
  }

  /**
   * @param array<string, mixed> $data
   */
  private static function createUser(array $data): self {
    try {
      $epoch = Carbon::createFromTimestamp(0);
      return self::query()->create([
        ...$data,
        "verificationCodeEmailSentDate" => $epoch,
        "failedLoginAttempts" => 0,
        "lastFailedLoginAttempt" => $epoch
      ]);
    } catch (\Throwable $error) {
      $errorMessage = "Couldn't create user. " . $error->getMessage();
      Log::addError("Couldn't create user", $errorMessage);
      throw new \RuntimeException($errorMessage, 0, $error);
    }
  }

  /**
   * @return Builder<User>
   */
  private static function filter(?string $filter, ?string $status, ?string $userRole): Builder {
    $query = self::query();

    if ($status !== null && strtolower($status) !== self::STATUS_ALL && UserStatus::isValid($status)) {
      $query->where("status", $status);
    }

    if ($userRole !== null && $userRole !== "") {
      $query->where("role", $userRole);
    }

    if ($filter !== null && $filter !== "") {
      $pattern = "%" . $filter . "%";
      $query->where(static fn (Builder $condition) => $condition
        ->where("firstName", "like", $pattern)
        ->orWhere("lastName", "like", $pattern)
        ->orWhere("email", "like", $pattern)
        ->orWhere("role", "like", $pattern));
    }

    return $query;
  }
}
