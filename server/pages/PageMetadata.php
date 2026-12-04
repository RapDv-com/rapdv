<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Pages;

use RapDv\AppBasicInfo;
use RapDv\Files\ImageProcessor;
use RapDv\Network\HttpStatus;
use RapDv\PagesDefinition;
use RapDv\Server\Request;
use RapDv\Server\Response;
use RapDv\System\Env;
use RapDv\System\Paths;

/**
 * Manifest, icons, robots.txt and sitemap.xml, generated from the app info and its pages
 */
final class PageMetadata {
  private const ICON_MIN_SIZE = 8;
  private const ICON_MAX_SIZE = 2500;
  private const ICON_TYPES = ["png", "jpg", "jpeg", "webp"];
  private const MANIFEST_ICON_SIZES = [512, 192, 128, 152, 144, 120, 114, 76, 72, 57];
  private const SVG_ICON_SIZE = 512;
  private const ICON_SVG = "client/assets/favicon.svg";
  private const ICON_PNG = "client/assets/favicon.png";
  private const ICON_CACHE_FOLDER = "icons";
  private const DYNAMIC_URL_CHARACTERS = ["*", "+", ":", ";", "?", "{", "}", "[", "]", "$", "\\"];
  private const IMAGICK_CLASS = "Imagick";

  /** @var PagesDefinition[] */
  private array $publicUrls = [];

  /**
   * @param \Closure(Request): string $getDomain
   * @param \Closure(): PagesDefinition[] $getDynamicUrls
   */
  public function __construct(
    private readonly AppBasicInfo $info,
    private readonly \Closure $getDomain,
    private readonly \Closure $getDynamicUrls
  ) {
  }

  /**
   * @param PagesDefinition[] $publicUrls
   */
  public function setPublicUrls(array $publicUrls): void {
    $this->publicUrls = $publicUrls;
  }

  public function getManifest(Request $req, Response $res): void {
    if ($this->info->customManifest !== null) {
      $res->json($this->info->customManifest);
      return;
    }

    $icons = [["src" => "/" . self::ICON_SVG, "type" => "image/svg+xml", "sizes" => self::SVG_ICON_SIZE . "x" . self::SVG_ICON_SIZE]];
    foreach (self::MANIFEST_ICON_SIZES as $size) {
      $icons[] = ["src" => "/assets/icons/" . $size . ".png", "type" => "image/png", "sizes" => $size . "x" . $size];
    }

    $res->json([
      "name" => $this->info->name,
      "icons" => $icons,
      "description" => $this->info->description,
      "background_color" => $this->info->themeColor,
      "theme_color" => $this->info->themeColor,
      "developer" => ["name" => "Konrad Gadzinowski"],
      "default_locale" => "en",
      "launch_path" => "/",
      "start_url" => "/",
      "display" => "fullscreen"
    ]);
  }

  /**
   * Scales the app icon, e.g. /assets/icons/128.png
   */
  public function getIcon(Request $req, Response $res): void {
    $iconSizeType = $req->params["icon"] ?? "";
    if (preg_match("/^(\\d+)\\.([a-zA-Z]+)$/", $iconSizeType, $matches) !== 1) {
      $res->status(HttpStatus::BAD_REQUEST)->type("text")->send("You need to specify icon size and type, e.g. '128.png'");
      return;
    }

    $type = strtolower($matches[2]);
    if (!in_array($type, self::ICON_TYPES, true)) {
      $res->status(HttpStatus::BAD_REQUEST)->type("text")->send("Unsupported icon type. Supported types: " . implode(", ", self::ICON_TYPES));
      return;
    }

    $size = min(max((int) $matches[1], self::ICON_MIN_SIZE), self::ICON_MAX_SIZE);
    $res->header("Cache-Control", "public, max-age=86400")->type($type)->send($this->renderIcon($size, $type));
  }

  public function getRobotsTxt(Request $req, Response $res): void {
    $res->status(HttpStatus::OK)->type("text")->send("User-agent: *\n\nSitemap: " . ($this->getDomain)($req) . "/sitemap.xml");
  }

  public function getSitemap(Request $req, Response $res): void {
    $allUrls = array_filter(
      [...$this->publicUrls, ...($this->getDynamicUrls)()],
      static fn (PagesDefinition $definition): bool => count($definition->paths) > 0 && !self::hasDynamicPath($definition)
    );
    usort($allUrls, static fn (PagesDefinition $a, PagesDefinition $b): int => $b->priority <=> $a->priority);

    $baseUrl = (string) Env::get("BASE_URL", "");
    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"https://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($allUrls as $definition) {
      $xml .= "  <url>\n" .
        "    <loc>" . htmlspecialchars($baseUrl . $definition->paths[0], ENT_XML1) . "</loc>\n" .
        "    <priority>" . $definition->priority . "</priority>\n" .
        "    <changefreq>" . htmlspecialchars($definition->changefreq, ENT_XML1) . "</changefreq>\n" .
        "  </url>\n";
    }
    $xml .= "</urlset>\n";

    $res->status(HttpStatus::OK)->type("xml")->send($xml);
  }

  private static function hasDynamicPath(PagesDefinition $definition): bool {
    foreach ($definition->paths as $path) {
      foreach (self::DYNAMIC_URL_CHARACTERS as $character) {
        if (str_contains($path, $character)) {
          return true;
        }
      }
    }
    return false;
  }

  /**
   * Icons are rendered from favicon.svg with Imagick, or from favicon.png with GD. Results are cached in the temp folder.
   */
  private function renderIcon(int $size, string $type): string {
    $svgPath = Paths::project(self::ICON_SVG);
    $pngPath = Paths::project(self::ICON_PNG);
    $sourcePath = class_exists(self::IMAGICK_CLASS) && is_file($svgPath) ? $svgPath : $pngPath;
    if (!is_file($sourcePath)) {
      throw new \RuntimeException("App icon is missing. Add " . self::ICON_PNG . ", or install the Imagick extension to use " . self::ICON_SVG . ".");
    }

    $cacheKey = md5($sourcePath . filemtime($sourcePath));
    $cachePath = Paths::temp(self::ICON_CACHE_FOLDER . DIRECTORY_SEPARATOR . $cacheKey . "-" . $size . "." . $type);
    if (is_file($cachePath)) {
      return (string) file_get_contents($cachePath);
    }

    $icon = $sourcePath === $svgPath ? self::renderSvgIcon($svgPath, $size, $type) : (new ImageProcessor())->createSquare((string) file_get_contents($pngPath), $size, $type);
    if (!is_dir(dirname($cachePath))) {
      mkdir(dirname($cachePath), 0775, true);
    }
    file_put_contents($cachePath, $icon);
    return $icon;
  }

  private static function renderSvgIcon(string $svgPath, int $size, string $type): string {
    $imagickClass = self::IMAGICK_CLASS;
    $image = new $imagickClass();
    $image->setBackgroundColor("transparent");
    $image->setResolution($size, $size);
    $image->readImage($svgPath);
    $image->cropThumbnailImage($size, $size);
    $image->setImageFormat($type);
    $icon = $image->getImageBlob();
    $image->clear();
    return $icon;
  }
}
