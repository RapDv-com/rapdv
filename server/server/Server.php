<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use RapDv\Auth\Auth;
use RapDv\Database\DatabaseConnection;
use RapDv\Database\System;
use RapDv\Database\UserSession;
use RapDv\Network\HttpStatus;
use RapDv\Pages\PageSetup;
use RapDv\RapDvApp;
use RapDv\ReqType;
use RapDv\System\Console;

/**
 * Handles a single request: static files, session, user, routing and errors
 */
final class Server {
  private const SECURITY_HEADERS = [
    "X-Frame-Options" => "SAMEORIGIN",
    "X-XSS-Protection" => "1; mode=block",
    "X-Content-Type-Options" => "nosniff"
  ];
  private const HTTPS = "https";
  private const NOT_FOUND_MESSAGE = "Not Found";
  private const PRODUCTION_ERROR_MESSAGE = "Something went wrong. Please try again later.";

  private ?RapDvApp $app = null;
  private ?DatabaseConnection $connection = null;

  /**
   * @param \Closure(): RapDvApp $createApp
   */
  public function __construct(private readonly \Closure $createApp) {
  }

  public function handleRequest(): void {
    $req = Request::fromGlobals();
    $res = new Response();
    $this->handle($req, $res);
    $res->emit($req->method === "HEAD");
  }

  public function handle(Request $req, Response $res): void {
    $staticFiles = new StaticFiles();
    if ($staticFiles->serve($req, $res)) {
      return;
    }

    $outputLevel = ob_get_level();
    $session = null;
    try {
      $app = $this->setupApp();
      $session = $this->startSession($req);
      Auth::loadUser($req);
      if ($req->user !== null) {
        $session->setLifetime(UserSession::DEFAULT_USER_EXPIRATION_TIME_SECONDS);
      }
      $this->addSecurityHeaders($res);
      $this->route($req, $res, $app);
    } catch (\Throwable $error) {
      self::discardUnfinishedOutput($outputLevel);
      $this->renderError($req, $res, $error);
    } finally {
      $session?->save();
    }
  }

  /**
   * Creates the app, connects to the database and adds all routes
   */
  public function setupApp(): RapDvApp {
    if ($this->app !== null) {
      return $this->app;
    }

    $isProduction = RapDvApp::isProduction();
    $app = ($this->createApp)();
    $database = $app->createDatabase();
    $app->getStorage();

    $this->connection = $app->connectDatabase($isProduction);
    $database->init($this->connection, $isProduction, $app->getModels());
    $database->initDatabaseContent($app->getRoles());

    $app->initAuth();
    $app->init(new Router(), $database);

    $this->addSetupRoutes($app);
    $pageMetadata = $this->addBasicRoutes($app);
    $app->getPages();
    $pageMetadata->setPublicUrls($app->getPublicUrls());

    $this->app = $app;
    return $app;
  }

  private function startSession(Request $req): SessionStorage {
    if ($this->connection === null) {
      throw new \RuntimeException("Database isn't connected.");
    }

    $session = new PhpSession($this->connection->sessionStore, UserSession::DEFAULT_GUEST_EXPIRATION_TIME_SECONDS, $req->protocol === self::HTTPS);
    $session->start();
    $req->session = $session;
    return $session;
  }

  private function addSetupRoutes(RapDvApp $app): void {
    if (System::getSystem()->isSetupFinished) {
      return;
    }
    $app->addRoute(Auth::SETUP_URL, ReqType::Get, PageSetup::render(...), "Setup", "Setup application", [Auth::SETUP]);
    $app->addRoute(Auth::SETUP_URL, ReqType::Post, PageSetup::finishSetup(...), "Setup", "Setup application", [Auth::SETUP]);
  }

  private function addBasicRoutes(RapDvApp $app): \RapDv\Pages\PageMetadata {
    $pageMetadata = $app->getPageMetadata();
    $app->addGenericRoute("/assets/manifest.json", ReqType::Get, $pageMetadata->getManifest(...));
    $app->addGenericRoute("/assets/icons/:icon", ReqType::Get, $pageMetadata->getIcon(...));
    $app->addGenericRoute("/robots.txt", ReqType::Get, $pageMetadata->getRobotsTxt(...));
    $app->addGenericRoute("/sitemap.xml", ReqType::Get, $pageMetadata->getSitemap(...));
    return $pageMetadata;
  }

  private function route(Request $req, Response $res, RapDvApp $app): void {
    $route = $app->getRouter()->findRoute($req);
    if ($route === null) {
      throw new HttpError(self::NOT_FOUND_MESSAGE, HttpStatus::NOT_FOUND);
    }

    ($route->handler)($req, $res);
    if (!$res->isFinished()) {
      $res->status(HttpStatus::NO_CONTENT)->send("");
    }
  }

  private function addSecurityHeaders(Response $res): void {
    foreach (self::SECURITY_HEADERS as $name => $value) {
      $res->header($name, $value);
    }
  }

  /**
   * Renders the app error view. In production, details of unexpected errors are hidden.
   */
  private function renderError(Request $req, Response $res, \Throwable $error): void {
    $status = $error instanceof HttpError ? $error->status : HttpStatus::INTERNAL_SERVER_ERROR;
    if ($status >= HttpStatus::INTERNAL_SERVER_ERROR) {
      Console::error($error->getMessage() . "\n" . $error->getTraceAsString());
    }

    $shownError = $error;
    if (RapDvApp::isProduction() && !$error instanceof HttpError) {
      $shownError = new HttpError(self::PRODUCTION_ERROR_MESSAGE, $status);
    }

    $res->reset();
    $this->addSecurityHeaders($res);
    try {
      if ($this->app === null) {
        throw $error;
      }
      $errorView = $this->app->getErrorView($shownError);
      $this->app->renderView($req, $res, $errorView->content, $errorView->title, $errorView->description, true);
      $res->status($status);
    } catch (\Throwable $renderError) {
      if ($renderError !== $error) {
        Console::error("Couldn't render error view. " . $renderError->getMessage());
      }
      $res->reset();
      $res->status($status)->type("text")->send($shownError->getMessage());
    }
  }

  /**
   * A page, which failed while rendering, can leave its HTML in an output buffer. It mustn't be sent with the error page.
   */
  private static function discardUnfinishedOutput(int $outputLevel): void {
    while (ob_get_level() > $outputLevel) {
      ob_end_clean();
    }
  }
}
