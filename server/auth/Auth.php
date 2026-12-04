<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Auth;

use Illuminate\Support\Carbon;
use RapDv\Database\System;
use RapDv\Database\User;
use RapDv\Database\UserSession;
use RapDv\Network\Network;
use RapDv\RapDvApp;
use RapDv\Role;
use RapDv\Server\FlashType;
use RapDv\Server\Request;
use RapDv\Server\Response;

final class Auth {
  public const SETUP = "AppSetupRun";
  public const SETUP_URL = "/__setup-app__";
  private const SESSION_USER_KEY = "userId";
  private const TOKEN_CHARACTERS = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
  private const TOKEN_MIN_LENGTH = 6;
  private const TOKEN_MAX_LENGTH = 10;

  /**
   * Loads the logged in user from the session
   */
  public static function loadUser(Request $req): void {
    $userId = $req->session->get(self::SESSION_USER_KEY);
    $req->user = is_string($userId) ? User::findUserById($userId) : null;
  }

  /**
   * Generates 6 to 10 random characters, 0-9 and A-Z
   */
  public static function generateRandomToken(): string {
    $length = random_int(self::TOKEN_MIN_LENGTH, self::TOKEN_MAX_LENGTH);
    $lastIndex = strlen(self::TOKEN_CHARACTERS) - 1;
    $token = "";
    for ($index = 0; $index < $length; $index++) {
      $token .= self::TOKEN_CHARACTERS[random_int(0, $lastIndex)];
    }
    return $token;
  }

  /**
   * @param string[] $rolesAllowed
   */
  public static function doesUserHaveAccess(?User $user, array $rolesAllowed = []): bool {
    if (count($rolesAllowed) === 0 || in_array(self::SETUP, $rolesAllowed, true)) {
      return true;
    }
    if ($user === null) {
      return in_array(Role::Guest, $rolesAllowed, true);
    }
    if (in_array(Role::LoggedIn, $rolesAllowed, true)) {
      return true;
    }
    return in_array($user->role, $rolesAllowed, true);
  }

  /**
   * Returns false and redirects, if the user can't access the page
   *
   * @param string[] $rolesAllowed
   */
  public static function checkUserAuthorization(Request $req, Response $res, array $rolesAllowed, RapDvApp $app): bool {
    $t = $app->getTranslations($req);

    if (in_array(self::SETUP, $rolesAllowed, true) && System::getSystem()->isSetupFinished) {
      $req->flash(FlashType::Warning, $t("Setup is finished. Restart the app in order to use this route for your own purposes."));
      $res->redirect("/");
      return false;
    }

    $user = $req->user;
    if ($user !== null && $user->isBanned()) {
      $req->flash(FlashType::Errors, $t("Your account was deactivated."));
      self::logout($req);
      $res->redirect("/");
      return false;
    }

    if (!self::doesUserHaveAccess($user, $rolesAllowed)) {
      $req->flash(FlashType::Errors, $t("You don't have an access to this page."));
      $res->redirect("/");
      return false;
    }

    return true;
  }

  /**
   * Returns false and redirects to the setup page, if the app isn't set up yet
   */
  public static function checkSystem(Request $req, Response $res): bool {
    if (!System::getSystem()->isSetupFinished && $req->path !== self::SETUP_URL) {
      $res->redirect(self::SETUP_URL);
      return false;
    }
    return true;
  }

  public static function logInUser(Request $req, User $user, callable $t): User {
    $user->refresh();
    if ($user->isBanned()) {
      self::logout($req);
      throw new \RuntimeException($t("Your account was deactivated. Please contact support for more information."));
    }

    // A new session ID prevents session fixation
    $req->session->regenerateId();
    $req->session->set(self::SESSION_USER_KEY, $user->id);
    $req->session->setLifetime(UserSession::DEFAULT_USER_EXPIRATION_TIME_SECONDS);
    $req->user = $user;

    UserSession::createUserSession($user, $req->session->getId(), Network::getUserIp($req), $req->get("user-agent"));
    return $user;
  }

  public static function logout(Request $req): void {
    $user = $req->user;
    if ($user !== null) {
      UserSession::removeUserSession($user, $req->session->getId());

      // Allow to log in again instantly
      $user->verificationCodeEmailSentDate = Carbon::createFromTimestamp(0);
      $user->save();
    }

    $req->session->remove(self::SESSION_USER_KEY);
    $req->session->regenerateId();
    $req->session->setLifetime(UserSession::DEFAULT_GUEST_EXPIRATION_TIME_SECONDS);
    $req->user = null;
  }

  public static function logoutSessionId(string $sessionId): void {
    UserSession::removeSession($sessionId);
  }
}
