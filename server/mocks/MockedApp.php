<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Mocks;

use RapDv\AppBasicInfo;
use RapDv\Database\Connectors\ConnectMariaDb;
use RapDv\Database\DatabaseConnection;
use RapDv\ErrorView;
use RapDv\Mailer\Mailer;
use RapDv\RapDvApp;
use RapDv\ReqType;
use RapDv\Server\Request;
use RapDv\Server\Response;

/**
 * Minimal app for testing the framework
 */
final class MockedApp extends RapDvApp {
  public function getBasicInfo(): AppBasicInfo {
    return new AppBasicInfo(name: "Test App", description: "It's a test app", themeColor: "#000000");
  }

  public function initAuth(): void {
  }

  public function connectDatabase(bool $isProduction): DatabaseConnection {
    return ConnectMariaDb::connect();
  }

  public function getPages(): void {
    $this->addRoute(
      "/",
      ReqType::Get,
      static fn (): string => "<div>Main Page</div>",
      "RapDv Blog - Create apps quickly",
      "RapDv is a rapid development framework for quickly creating any web application."
    );
    $this->addRoute("/terms", ReqType::Get, static fn (): string => "<div>Terms and conditions</div>", "Terms and Conditions", "Our terms and conditions");
    $this->addRoute("/privacy", ReqType::Get, static fn (): string => "<div>Privacy policy</div>", "Privacy Policy", "Our privacy policy");
  }

  public function getLayout(
    Request $req,
    Response $res,
    string $canonicalUrl,
    string $title,
    string $description,
    string $content,
    bool $disableIndexing,
    string $clientFilesId,
    mixed $otherOptions = null
  ): string {
    return "<!DOCTYPE html><html><head><title>" . htmlspecialchars($title) . "</title></head><body><main>" . $content . "</main></body></html>";
  }

  public function getErrorView(\Throwable $error): ErrorView {
    return new ErrorView(title: "Error | Test App", description: "Something went wrong", content: "<div>" . htmlspecialchars($error->getMessage()) . "</div>");
  }

  public function getRoles(): array {
    return ["Writer"];
  }

  public function getStorage(): void {
  }

  public function startRecurringTasks(Mailer $mailer): void {
  }
}
