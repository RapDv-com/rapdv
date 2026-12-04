<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use PHPUnit\Framework\TestCase;
use RapDv\Mocks\MockedApp;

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
}
