<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Auth;

use Illuminate\Support\Carbon;
use RapDv\AppBasicInfo;
use RapDv\Database\User;
use RapDv\Database\UserRole;
use RapDv\Database\UserStatus;
use RapDv\Mailer\CheckEmail;
use RapDv\Mailer\EmailExistance;
use RapDv\Mailer\Mailer;
use RapDv\Server\Request;
use RapDv\System\Console;
use RapDv\System\Env;

/**
 * Logging in with codes sent by email, so users don't need passwords
 */
final class AuthEmailCodes {
  private const TOKEN_MAX_AGE_SECONDS = 3 * 60 * 60; // 3h
  private const RESEND_AFTER_SECONDS = 2 * 60 * 60; // 2h
  private const MAX_FAILED_ATTEMPTS = 10;
  private const FAILED_WAIT_TIME_SECONDS = 15 * 60; // 15min
  private const BANNED_EMAILS = ["test.com", "test.net"];

  /**
   * Creates the user if needed, and sends the verification email
   *
   * @param callable|null $sendCustomEmail fn(User $user, AppBasicInfo $appBasicInfo, Mailer $mailer, ?string $customVerificationUrl)
   */
  public static function initLogIn(
    Request $req,
    string $email,
    AppBasicInfo $appBasicInfo,
    Mailer $mailer,
    string $firstName = "",
    string $lastName = "",
    string $role = UserRole::User,
    ?string $customVerificationUrl = null,
    ?callable $sendCustomEmail = null
  ): User {
    if (self::isEmailBanned($email)) {
      throw new \InvalidArgumentException("We can't accept this email address.");
    }

    $user = User::findUserByEmail($email);
    if ($user === null) {
      self::checkEmailExistance($email);
      $user = User::createUserForAuthEmailCodes($email, false, $firstName, $lastName, $role, UserStatus::Live, "");
    }

    if ($sendCustomEmail !== null) {
      $sendCustomEmail($user, $appBasicInfo, $mailer, $customVerificationUrl);
    } else {
      self::sendVerificationEmail($user, $appBasicInfo, $mailer, $customVerificationUrl);
    }
    return $user;
  }

  public static function verifyEmail(Request $req, string $email, string $code, callable $t): void {
    $specifiedUser = User::findUserByEmail($email);

    $isBlocked = $specifiedUser !== null
      && $specifiedUser->failedLoginAttempts >= self::MAX_FAILED_ATTEMPTS
      && $specifiedUser->lastFailedLoginAttempt !== null
      && $specifiedUser->lastFailedLoginAttempt->getTimestamp() > time() - self::FAILED_WAIT_TIME_SECONDS;
    if ($isBlocked) {
      throw new \RuntimeException("Too many failed attempts. Try again later.");
    }

    $user = User::query()
      ->where("email", $email)
      ->where("emailVerificationCode", $code)
      ->where("verificationCodeEmailSentDate", ">", Carbon::now()->subSeconds(self::TOKEN_MAX_AGE_SECONDS))
      ->first();

    if ($user === null) {
      if ($specifiedUser !== null) {
        $specifiedUser->failedLoginAttempts += 1;
        $specifiedUser->lastFailedLoginAttempt = Carbon::now();
        $specifiedUser->save();
      }
      throw new \RuntimeException("Email verification code is invalid.");
    }

    $epoch = Carbon::createFromTimestamp(0);
    $user->emailVerified = true;
    $user->emailVerificationCode = null;
    $user->failedLoginAttempts = 0;
    $user->lastFailedLoginAttempt = $epoch;
    // Allow to log in again instantly
    $user->verificationCodeEmailSentDate = $epoch;
    $user->save();

    Auth::logInUser($req, $user, $t);
  }

  public static function sendVerificationEmail(User $user, AppBasicInfo $appBasicInfo, Mailer $mailer, ?string $customVerificationUrl = null): void {
    $sentDate = $user->verificationCodeEmailSentDate?->getTimestamp() ?? 0;
    if ($sentDate >= time() - self::RESEND_AFTER_SECONDS) {
      throw new \RuntimeException("A verification email was already sent less than two hours ago. Please use the link you received.");
    }

    $user->emailVerificationCode = Auth::generateRandomToken();
    $user->save();

    $verificationUrlBase = $customVerificationUrl ?? Env::get("BASE_URL", "") . "/verify-email/" . rawurlencode((string) $user->email) . "/";
    $verificationUrl = $verificationUrlBase . $user->emailVerificationCode;
    $appName = htmlspecialchars($appBasicInfo->name);

    $mailer->sendMailAsSupport(
      $appBasicInfo->name . " Email Verification",
      [(string) $user->email],
      [],
      [],
      null,
      "Welcome to " . $appName . "!<br/><br/>\n" .
      "    In order to log in please use this verification code:<br/><br/>\n" .
      "    <b>" . $user->emailVerificationCode . "</b><br/><br/>\n" .
      "    You can also log in, by using link below:<br/><br/>\n" .
      "    <a href=\"" . htmlspecialchars($verificationUrl) . "\" target=\"_blank\">Log In to " . $appName . "</a><br/><br/>\n" .
      "    Have an amazing day!<br/>\n" .
      "    " . $appName
    );

    // Update sent time here, to allow user to receive it again if email fails
    $user->verificationCodeEmailSentDate = Carbon::now();
    $user->save();
  }

  private static function isEmailBanned(string $email): bool {
    $emailParts = explode("@", $email);
    $emailDomain = $emailParts[1] ?? "";
    if ($emailDomain === "") {
      return true;
    }

    $customBannedDomains = array_filter(array_map("trim", explode(",", (string) Env::get("BANNED_EMAIL_DOMAINS", ""))));
    foreach ([...self::BANNED_EMAILS, ...$customBannedDomains] as $bannedDomain) {
      if (str_contains($emailDomain, $bannedDomain)) {
        return true;
      }
    }
    return false;
  }

  private static function checkEmailExistance(string $email): void {
    if (!Env::isTrue("CHECK_EMAIL_EXISTANCE_ON_ACCOUNT_CREATION")) {
      return;
    }

    try {
      $emailExistance = CheckEmail::doesEmailExist($email);
    } catch (\Throwable $error) {
      Console::warn("Couldn't check email existance: " . $email . " Error: " . $error->getMessage());
      return;
    }

    if ($emailExistance === EmailExistance::DoesntExist) {
      throw new \RuntimeException("We couldn't verify the existance of your email. Please log in with Google or contact us.");
    }
  }
}
