<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use PHPUnit\Framework\TestCase;
use RapDv\Mocks\MockedApp;
use RapDv\Network\HttpStatus;

final class ServerTest extends TestCase {
  public function testMainLayoutExists(): void {
    $app = new MockedApp();
    $html = $app->getLayout(Request::create(), new Response(), "/", "Title", "Description", "<p>Content</p>", false, "test");
    $this->assertStringContainsString("<p>Content</p>", $html);
  }

  public function testErrorViewIsDefined(): void {
    $app = new MockedApp();
    $errorView = $app->getErrorView(new \RuntimeException("Test error"));
    $this->assertStringContainsString("Test error", $errorView->content);
  }

  public function testUnfinishedHtmlOfFailedPageIsNotSent(): void {
    $outputLevel = ob_get_level();
    $server = new Server(static function (): never {
      ob_start();
      echo "<div>Unfinished page";
      throw new \RuntimeException("Page failed");
    });

    $res = new Response();
    $server->handle(Request::create(), $res);

    $this->assertSame($outputLevel, ob_get_level());
    $this->assertStringNotContainsString("Unfinished page", $res->getBody());
    $this->assertSame(HttpStatus::INTERNAL_SERVER_ERROR, $res->getStatus());
  }
}
