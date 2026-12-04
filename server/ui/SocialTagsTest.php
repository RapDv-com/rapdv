<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use PHPUnit\Framework\TestCase;

final class SocialTagsTest extends TestCase {
  public function testEscapesValues(): void {
    $html = SocialTags(url: "https://rapdv.com", siteName: "RapDv", title: "Apps & \"sites\"", description: "Description", imageUrl: "/banner.webp");
    $this->assertStringContainsString('<meta property="og:title" content="Apps &amp; &quot;sites&quot;">', $html);
    $this->assertStringNotContainsString("twitter:site", $html);
  }
}
