<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use PHPUnit\Framework\TestCase;

final class CardTest extends TestCase {
  public function testRendersTitleIconAndChildren(): void {
    $html = Card(title: "Title", icon: "bi bi-box", class: "h-100", children: ["<p>Content</p>"]);
    $this->assertStringContainsString('<div class="card mb-3 h-100">', $html);
    $this->assertStringContainsString('<h5 class="card-title"><i class="bi bi-box rapdv-font-icon"></i>Title</h5>', $html);
    $this->assertStringContainsString("<p>Content</p>", $html);
  }

  public function testCardWithLinkIsAnAnchor(): void {
    $html = Card(href: "/docs", noMargin: true);
    $this->assertStringStartsWith('<a class="card text-decoration-none rapdv-card-link" href="/docs">', $html);
  }
}
