<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RapDv\Tasks\Tasks;

/**
 * Sessions of logged in users, e.g. to show them, or log out from all devices
 *
 * @property ?string $userId
 * @property ?string $sessionId
 * @property ?string $ip
 * @property ?string $userAgent
 * @property ?Carbon $expiresDate
 * @property-read ?User $user
 */
class UserSession extends RapDvBaseEntity {
  public const FOREIGN_KEYS = ["userId" => User::class];
  public const DEFAULT_USER_EXPIRATION_TIME_SECONDS = 365 * 24 * 60 * 60; // 1yr
  public const DEFAULT_GUEST_EXPIRATION_TIME_SECONDS = 30 * 60; // 30min
  private const REMOVE_EXPIRED_SESSIONS_EVERY_MS = 24 * 60 * 60 * 1000; // 24h
  private const REMOVE_EXPIRED_SESSIONS_TIMER_KEY = "REMOVE_EXPIRED_SESSIONS";
  private const USER_AGENT_MAX_LENGTH = 255;

  protected $table = "user_sessions";

  protected $casts = [
    "expiresDate" => "datetime"
  ];

  /**
   * @return BelongsTo<User, UserSession>
   */
  public function user(): BelongsTo {
    return $this->belongsTo(User::class, "userId");
  }

  public static function createUserSession(User $user, string $sessionId, ?string $ip, ?string $userAgent): self {
    self::removeSession($sessionId);

    return self::query()->create([
      "userId" => $user->id,
      "sessionId" => $sessionId,
      "ip" => $ip,
      "userAgent" => $userAgent !== null ? mb_substr($userAgent, 0, self::USER_AGENT_MAX_LENGTH) : null,
      "expiresDate" => Carbon::now()->addSeconds(self::DEFAULT_USER_EXPIRATION_TIME_SECONDS)
    ]);
  }

  /**
   * @return Collection<int, UserSession>
   */
  public static function findSessions(User $user): Collection {
    return self::query()->where("userId", $user->id)->oldest(self::CREATED_AT)->get();
  }

  public static function findUserSession(User $user, string $sessionId): ?self {
    return self::query()->where(["userId" => $user->id, "sessionId" => $sessionId])->first();
  }

  public static function findSession(string $sessionId): ?self {
    if ($sessionId === "") {
      return null;
    }
    return self::query()->where("sessionId", $sessionId)->first();
  }

  public static function removeUserSession(User $user, string $sessionId): int {
    return self::query()->where(["userId" => $user->id, "sessionId" => $sessionId])->delete();
  }

  public static function removeSession(string $sessionId): int {
    if ($sessionId === "") {
      return 0;
    }
    return self::query()->where("sessionId", $sessionId)->delete();
  }

  public static function removeAllUserSessions(User $user): int {
    return self::query()->where("userId", $user->id)->delete();
  }

  public static function removeAllExpiredSessions(): int {
    return self::query()->where("expiresDate", "<", Carbon::now())->delete();
  }

  public static function startJobForRemovingAllExpiredSessions(): void {
    Tasks::startJob(self::REMOVE_EXPIRED_SESSIONS_TIMER_KEY, [self::class, "removeAllExpiredSessions"], self::REMOVE_EXPIRED_SESSIONS_EVERY_MS);
  }

  public static function stopJobForRemovingAllExpiredSessions(): void {
    Tasks::stopJob(self::REMOVE_EXPIRED_SESSIONS_TIMER_KEY);
  }

  public function isValid(): bool {
    return $this->expiresDate !== null && $this->expiresDate->isFuture();
  }
}
