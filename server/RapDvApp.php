<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv;

use RapDv\Auth\Auth;
use RapDv\Database\Database;
use RapDv\Database\DatabaseConnection;
use RapDv\Database\ImageFile;
use RapDv\Database\Log;
use RapDv\Database\LogType;
use RapDv\Database\RapDvBaseEntity;
use RapDv\Database\UserSession;
use RapDv\Mailer\Mailer;
use RapDv\Network\HttpStatus;
use RapDv\Pages\PageMetadata;
use RapDv\Server\ClientFiles;
use RapDv\Server\Csrf;
use RapDv\Server\FlashType;
use RapDv\Server\HttpError;
use RapDv\Server\Request;
use RapDv\Server\Response;
use RapDv\Server\Router;
use RapDv\System\Env;
use RapDv\Upload\Upload;

/**
 * Base class of the app. Extend it in server/App.php, which shows the big picture of the whole app:
 * basic info, database, models, pages, layout, error view, roles and recurring tasks.
 *
 * Page handlers are called with: (Request $req, Response $res, RapDvApp $app, Mailer $mailer)
 * - addRoute() handlers return the page content (HTML), which is placed in the layout, or null if they already responded
 * - addGenericRoute() and addEndpoint() handlers send the response themselves, e.g. $res->json($data)
 */
abstract class RapDvApp {
  protected const MAX_FILES = 5;
  protected const MAX_FILE_SIZE_KB = 5120;
  private const BYTES_IN_KB = 1024;
  private const DEFAULT_TITLE = "---";
  private const PRODUCTION = "production";
  private const SAFE_METHODS = ["GET", "HEAD", "OPTIONS"];

  protected Router $router;
  protected Database $database;
  protected Mailer $mailer;
  protected Upload $upload;

  /** @var PagesDefinition[] */
  protected array $publicUrls = [];

  /** @var array<class-string<RapDvBaseEntity>> */
  private array $models = [];

  /** @var string[][] */
  private array $similarRoutes = [];

  abstract public function getBasicInfo(): AppBasicInfo;

  abstract public function initAuth(): void;

  abstract public function connectDatabase(bool $isProduction): DatabaseConnection;

  /**
   * Registers app models with addModel()
   */
  abstract public function getStorage(): void;

  /**
   * Adds all pages and endpoints with addRoute(), addGenericRoute() and addEndpoint()
   */
  abstract public function getPages(): void;

  /**
   * Returns the whole HTML document, with the page content inside
   */
  abstract public function getLayout(
    Request $req,
    Response $res,
    string $canonicalUrl,
    string $title,
    string $description,
    string $content,
    bool $disableIndexing,
    string $clientFilesId,
    mixed $otherOptions = null
  ): string;

  abstract public function getErrorView(\Throwable $error): ErrorView;

  /**
   * Starts jobs with Tasks::startJob(), they are run by "php rapdv tasks"
   */
  abstract public function startRecurringTasks(Mailer $mailer): void;

  public static function isProduction(): bool {
    return Env::get("APP_ENV") === self::PRODUCTION;
  }

  public function init(Router $router, Database $database): void {
    $this->router = $router;
    $this->database = $database;
    $this->upload = new Upload(static::MAX_FILE_SIZE_KB * self::BYTES_IN_KB, static::MAX_FILES);
    $this->mailer = new Mailer(
      (string) Env::get("SEND_FROM_NAME", ""),
      (string) Env::get("SEND_FROM_EMAIL", ""),
      (string) Env::get("SEND_FROM_LOGIN", ""),
      (string) Env::get("SEND_FROM_PASSWORD", ""),
      (string) Env::get("SEND_FROM_HOST", ""),
      (string) Env::get("SEND_FROM_PORT", ""),
      self::isProduction()
    );
    $this->mailer->setOnMailSentListener(static function (string $subject, array $to, array $cc, array $bcc, string $from, ?string $replyTo, string $contentHtml): void {
      Log::add("Sent email: " . $subject, LogType::EmailSent, self::describeEmail($subject, $to, $cc, $bcc, $from, $replyTo, $contentHtml));
    });
    $this->mailer->setOnMailSendErrorListener(static function (\Throwable $error, string $subject, array $to, array $cc, array $bcc, string $from, ?string $replyTo, string $contentHtml): void {
      $description = self::describeEmail($subject, $to, $cc, $bcc, $from, $replyTo, $contentHtml) . "<br/><br/><br/>Error:<br/><br/>" . htmlspecialchars($error->getMessage());
      Log::add("Couldn't send email: " . $subject, LogType::Error, $description);
    });
  }

  public function startAllRecurringTasks(): void {
    ImageFile::startJobForRemovingAllUnusedImages();
    UserSession::startJobForRemovingAllExpiredSessions();
    $this->startRecurringTasks($this->mailer);
  }

  /**
   * Adds a page. The content is placed in the layout from getLayout().
   *
   * @param callable $content fn(Request $req, Response $res, RapDvApp $app, Mailer $mailer): ?string
   * @param string|\Closure|null $title Text, or fn(Request $req, Response $res): string
   * @param string|\Closure|null $description Text, or fn(Request $req, Response $res): string
   * @param string[] $restrictions Roles allowed to see the page, e.g. [Role::Guest] or [UserRole::Admin]
   * @param bool|\Closure $disableIndexing Hides the page from search engines, or fn(Request $req, Response $res): bool
   */
  public function addRoute(
    string|PageDefinition $path,
    ReqType $reqType,
    callable $content,
    string|\Closure|null $title = null,
    string|\Closure|null $description = null,
    array $restrictions = [],
    bool|\Closure $disableIndexing = false,
    bool $enableFilesUpload = false,
    mixed $otherOptions = null
  ): void {
    $pageDefinition = $path instanceof PageDefinition ? $path : new PageDefinition($path);
    $isPublic = count($restrictions) === 0 && $disableIndexing === false;
    if ($isPublic && !$this->isPublicUrlAdded($pageDefinition->path)) {
      $this->publicUrls[] = new PagesDefinition([$pageDefinition->path], $pageDefinition->priority, $pageDefinition->changefreq);
    }

    $content = \Closure::fromCallable($content);
    $renderPage = function (Request $req, Response $res) use ($content, $title, $description, $disableIndexing, $otherOptions): void {
      $renderedContent = $content($req, $res, $this, $this->mailer);
      if ($res->isFinished()) {
        return;
      }
      if ($renderedContent === null) {
        $res->status(HttpStatus::NO_CONTENT)->send("");
        return;
      }
      $this->renderView($req, $res, (string) $renderedContent, $title, $description, $disableIndexing, $otherOptions);
    };

    $this->addGenericRoute($pageDefinition->path, $reqType, $renderPage, $restrictions, $enableFilesUpload);
  }

  /**
   * Adds the same page under many paths
   *
   * @param string[]|PagesDefinition $paths
   * @param string[] $restrictions
   */
  public function addRoutes(
    array|PagesDefinition $paths,
    ReqType $reqType,
    callable $content,
    string|\Closure|null $title = null,
    string|\Closure|null $description = null,
    array $restrictions = [],
    bool|\Closure $disableIndexing = false,
    bool $enableFilesUpload = false,
    mixed $otherOptions = null
  ): void {
    foreach ($this->getPageDefinitions($paths, $restrictions, $disableIndexing) as $pageDefinition) {
      $this->addRoute($pageDefinition, $reqType, $content, $title, $description, $restrictions, $disableIndexing, $enableFilesUpload, $otherOptions);
    }
  }

  /**
   * Adds a page with fixed HTML, without the layout
   *
   * @param string[] $restrictions
   */
  public function addSimpleRoute(string $path, ReqType $reqType, string $html, array $restrictions = [], bool $enableFilesUpload = false): void {
    $this->addGenericRoute($path, $reqType, static function (Request $req, Response $res) use ($html): void {
      $res->type("html")->send(Csrf::injectToken($req, $html));
    }, $restrictions, $enableFilesUpload);
  }

  /**
   * Adds a route, which sends the response itself
   *
   * @param callable $logic fn(Request $req, Response $res, RapDvApp $app, Mailer $mailer): void
   * @param string[] $restrictions
   */
  public function addGenericRoute(string $path, ReqType $reqType, callable $logic, array $restrictions = [], bool $enableFilesUpload = false): void {
    $this->addHandler($path, $reqType, $logic, $restrictions, $enableFilesUpload, true, [$this, "beforeRouteIsRendered"]);
  }

  /**
   * @param string[]|PagesDefinition $paths
   * @param string[] $restrictions
   */
  public function addGenericRoutes(array|PagesDefinition $paths, ReqType $reqType, callable $logic, array $restrictions = [], bool $enableFilesUpload = false): void {
    foreach ($this->getPageDefinitions($paths, $restrictions, false) as $pageDefinition) {
      $this->addGenericRoute($pageDefinition->path, $reqType, $logic, $restrictions, $enableFilesUpload);
    }
  }

  /**
   * Adds an API endpoint, which sends the response itself, e.g. with $res->json($data)
   *
   * @param callable $logic fn(Request $req, Response $res, RapDvApp $app, Mailer $mailer): void
   * @param string[] $restrictions
   */
  public function addEndpoint(
    string $path,
    ReqType $reqType,
    callable $logic,
    array $restrictions = [],
    bool $enableFilesUpload = false,
    bool $skipCsrfCheck = false
  ): void {
    $this->addHandler($path, $reqType, $logic, $restrictions, $enableFilesUpload, !$skipCsrfCheck, [$this, "beforeEndpointIsCalled"]);
  }

  /**
   * Adds an endpoint without any checks, e.g. for webhooks. The raw body is available in $req->rawBody.
   *
   * @param callable $logic fn(Request $req, Response $res, RapDvApp $app, Mailer $mailer): void
   */
  public function addRawEndpoint(string $path, ReqType $reqType, callable $logic): void {
    $logic = \Closure::fromCallable($logic);
    $this->router->add($reqType, $path, fn (Request $req, Response $res) => $logic($req, $res, $this, $this->mailer));
  }

  /**
   * Called before each route. Return false, after sending a response, to stop the route.
   *
   * @param string[] $rolesAllowed
   */
  public function beforeRouteIsRendered(Request $req, Response $res, array $rolesAllowed): bool {
    return true;
  }

  /**
   * Called before each endpoint. Return false, after sending a response, to stop the endpoint.
   *
   * @param string[] $rolesAllowed
   */
  public function beforeEndpointIsCalled(Request $req, Response $res, array $rolesAllowed): bool {
    return true;
  }

  /**
   * Renders the page content inside the layout
   */
  public function renderView(
    Request $req,
    Response $res,
    string $content,
    string|\Closure|null $title = null,
    string|\Closure|null $description = null,
    bool|\Closure $disableIndexing = false,
    mixed $otherOptions = null
  ): void {
    $pageTitle = $title instanceof \Closure ? (string) $title($req, $res) : ($title ?? self::DEFAULT_TITLE);
    $pageDescription = $description instanceof \Closure ? (string) $description($req, $res) : ($description ?? "");
    $pageDisableIndexing = $disableIndexing instanceof \Closure ? (bool) $disableIndexing($req, $res) : $disableIndexing;

    $path = $req->path === "/" ? "" : $req->path;
    $canonicalUrl = Env::get("BASE_URL", "") . $path;

    $html = $this->getLayout($req, $res, $canonicalUrl, $pageTitle, $pageDescription, $content, $pageDisableIndexing, ClientFiles::getId(), $otherOptions);
    $res->type("html")->send(Csrf::injectToken($req, $html));
  }

  /**
   * Registers an app model, e.g. $this->addModel(Post::class)
   *
   * @param class-string<RapDvBaseEntity> $modelClass
   */
  public function addModel(string $modelClass): void {
    if (!in_array($modelClass, $this->models, true)) {
      $this->models[] = $modelClass;
    }
  }

  /**
   * @return array<class-string<RapDvBaseEntity>>
   */
  public function getModels(): array {
    return $this->models;
  }

  public function getPageMetadata(): PageMetadata {
    return new PageMetadata($this->getBasicInfo(), $this->getDomain(...), $this->getDynamicUrls(...));
  }

  /**
   * @return PagesDefinition[]
   */
  public function getPublicUrls(): array {
    return $this->publicUrls;
  }

  /**
   * @return string[][]
   */
  public function getSimilarRoutes(): array {
    return $this->similarRoutes;
  }

  public function getRouter(): Router {
    return $this->router;
  }

  public function getMailer(): Mailer {
    return $this->mailer;
  }

  public function getUpload(): Upload {
    return $this->upload;
  }

  public function getProtocol(Request $req): string {
    $baseUrl = Env::get("BASE_URL", "");
    return $baseUrl !== "" ? explode("://", $baseUrl)[0] : $req->protocol;
  }

  public function getHost(Request $req): string {
    $baseUrl = Env::get("BASE_URL", "");
    return $baseUrl !== "" && str_contains($baseUrl, "://") ? explode("://", $baseUrl, 2)[1] : $req->host;
  }

  public function getDomain(Request $req): string {
    return $this->getProtocol($req) . "://" . $this->getHost($req);
  }

  /**
   * URLs added to the sitemap, e.g. articles
   *
   * @return PagesDefinition[]
   */
  public function getDynamicUrls(): array {
    return [];
  }

  /**
   * Custom user roles, besides UserRole::User and UserRole::Admin
   *
   * @return string[]
   */
  public function getRoles(): array {
    return [];
  }

  public function createDatabase(): Database {
    return new Database();
  }

  /**
   * Returns a function translating texts for the request, e.g. based on the user's language
   */
  public function getTranslations(Request $req): \Closure {
    return static fn (string $text): string => $text;
  }

  /**
   * Redirects, unless it's already the requested page. Returns true if redirected.
   */
  public function redirectToPage(Request $req, Response $res, string $url, ?string $flashMessage = null, FlashType $flashType = FlashType::Warning): bool {
    if ($req->path === $url) {
      return false;
    }
    if ($flashMessage !== null) {
      $req->flash($flashType, $flashMessage);
    }
    $res->redirect($url);
    return true;
  }

  /**
   * @param string[] $restrictions
   */
  private function addHandler(string $path, ReqType $reqType, callable $logic, array $restrictions, bool $enableFilesUpload, bool $checkCsrf, callable $beforeCall): void {
    $logic = \Closure::fromCallable($logic);
    $this->router->add($reqType, $path, function (Request $req, Response $res) use ($logic, $restrictions, $enableFilesUpload, $checkCsrf, $beforeCall): void {
      if ($enableFilesUpload) {
        $this->upload->readFiles($req, $req->filesData);
      }
      if ($checkCsrf && !in_array($req->method, self::SAFE_METHODS, true) && !Csrf::isRequestValid($req)) {
        throw new HttpError("Invalid CSRF token. Please refresh the page and try again.", HttpStatus::FORBIDDEN);
      }
      if (!Auth::checkUserAuthorization($req, $res, $restrictions, $this) || !$beforeCall($req, $res, $restrictions) || !Auth::checkSystem($req, $res)) {
        return;
      }
      $logic($req, $res, $this, $this->mailer);
    });
  }

  private function isPublicUrlAdded(string $path): bool {
    foreach ($this->publicUrls as $publicUrl) {
      if (in_array($path, $publicUrl->paths, true)) {
        return true;
      }
    }
    return false;
  }

  /**
   * @param string[]|PagesDefinition $paths
   * @param string[] $restrictions
   * @return PageDefinition[]
   */
  private function getPageDefinitions(array|PagesDefinition $paths, array $restrictions, bool|\Closure $disableIndexing): array {
    $pagesDefinition = $paths instanceof PagesDefinition ? $paths : new PagesDefinition($paths);
    $this->similarRoutes[] = $pagesDefinition->paths;
    if (count($restrictions) === 0 && $disableIndexing === false) {
      $this->publicUrls[] = $pagesDefinition;
    }

    return array_map(
      static fn (string $path): PageDefinition => new PageDefinition($path, $pagesDefinition->priority, $pagesDefinition->changefreq),
      $pagesDefinition->paths
    );
  }

  /**
   * @param string[] $to
   * @param string[] $cc
   * @param string[] $bcc
   */
  private static function describeEmail(string $subject, array $to, array $cc, array $bcc, string $from, ?string $replyTo, string $contentHtml): string {
    $escape = static fn (string $text): string => htmlspecialchars($text);
    return "To: " . $escape(implode(", ", $to)) . "<br/>CC: " . $escape(implode(", ", $cc)) . "<br/>BCC: " . $escape(implode(", ", $bcc)) .
      "<br/>From: " . $escape($from) . "<br/>Reply to: " . $escape($replyTo ?? "") . "<br/><br/>" . $escape($subject) . "<br/><br/><br/> " . $contentHtml;
  }
}
