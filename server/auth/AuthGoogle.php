<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Auth;

use League\OAuth2\Client\Provider\Google;
use League\OAuth2\Client\Provider\GoogleUser;
use RapDv\Database\User;
use RapDv\Database\UserRole;
use RapDv\Database\UserStatus;
use RapDv\RapDvApp;
use RapDv\Server\Request;
use RapDv\Server\Response;
use RapDv\System\Console;
use RapDv\System\Env;

/**
 * Logging in with Google (OAuth 2.0), based on league/oauth2-google
 */
final class AuthGoogle {
  public const PROVIDER_NAME = "google";
  public const CALLBACK_PATH = "/log-in/google/callback";
  private const DEBUG = false;
  private const SESSION_STATE_KEY = "googleOAuthState";
  private const SCOPES = ["email", "profile"];

  public static function isConfigured(): bool {
    $isConfigured = Env::get("GOOGLE_CLIENT_ID", "") !== "";
    if (!$isConfigured) {
      Console::warn("Google OAuth2 is not configured. GOOGLE_CLIENT_ID is missing.");
    }
    return $isConfigured;
  }

  /**
   * Redirects the user to Google, to log in
   */
  public static function authenticate(Request $req, Response $res): void {
    $provider = self::createProvider();
    $authorizationUrl = $provider->getAuthorizationUrl(["scope" => self::SCOPES]);
    $req->session->set(self::SESSION_STATE_KEY, $provider->getState());
    $res->redirect($authorizationUrl);
  }

  /**
   * Handles the redirect back from Google and logs the user in
   */
  public static function handleCallback(Request $req, RapDvApp $app): User {
    $expectedState = $req->session->get(self::SESSION_STATE_KEY);
    $req->session->remove(self::SESSION_STATE_KEY);

    $state = (string) ($req->query["state"] ?? "");
    if (!is_string($expectedState) || $expectedState === "" || !hash_equals($expectedState, $state)) {
      throw new \RuntimeException("Invalid log in request. Please try again.");
    }
    if (isset($req->query["error"])) {
      throw new \RuntimeException("Logging in with Google was cancelled.");
    }

    $provider = self::createProvider();
    $accessToken = $provider->getAccessToken("authorization_code", ["code" => (string) ($req->query["code"] ?? "")]);
    $profile = $provider->getResourceOwner($accessToken);
    if (!$profile instanceof GoogleUser) {
      throw new \RuntimeException("Couldn't read Google profile.");
    }

    $profileData = $profile->toArray();
    if (self::DEBUG) {
      Console::info("GOOGLE DATA: " . json_encode($profileData));
    }

    return self::loginUsingSocialProvider(
      $req,
      self::PROVIDER_NAME,
      (string) $profile->getId(),
      (string) $profile->getEmail(),
      $profile->getFirstName() ?? "",
      $profile->getLastName() ?? "",
      ($profileData["email_verified"] ?? false) === true,
      $profile->getAvatar(),
      $app->getTranslations($req)
    );
  }

  public static function loginUsingSocialProvider(
    Request $req,
    string $provider,
    string $id,
    string $email,
    string $firstName,
    string $lastName,
    bool $verifiedEmail,
    ?string $pictureUrl,
    callable $t
  ): User {
    if ($email === "") {
      throw new \RuntimeException("Your account doesn't have an email address.");
    }

    $user = User::findUserByEmail($email);
    if ($user === null) {
      $user = User::createUserForAuthEmailCodes($email, $verifiedEmail, $firstName, $lastName, UserRole::User, UserStatus::Live, "");
    }

    $user->addProvider($id, $provider);
    if ($user->photoId === null && $pictureUrl !== null && $pictureUrl !== "") {
      $user->setPhotoFromUrl($pictureUrl);
    }
    if (!$user->emailVerified && $verifiedEmail) {
      $user->emailVerified = true;
    }
    $user->save();

    return Auth::logInUser($req, $user, $t);
  }

  private static function createProvider(): Google {
    return new Google([
      "clientId" => Env::get("GOOGLE_CLIENT_ID", ""),
      "clientSecret" => Env::get("GOOGLE_CLIENT_SECRET", ""),
      "redirectUri" => Env::get("BASE_URL", "") . self::CALLBACK_PATH
    ]);
  }
}
