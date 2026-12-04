<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\View;

use RapDv\Server\Csrf;
use RapDv\System\Paths;

/**
 * Renders plain PHP templates, e.g. View::render("posts/List", ["posts" => $posts])
 *
 * App templates are stored in server/views, e.g. server/views/posts/List.php
 * Framework templates start with "rapdv/", e.g. "rapdv/ui/Input" is server/views/ui/Input.php in the framework.
 *
 * Inside a template, $this is the View, so you can use:
 * - $this->e($text) to escape text
 * - $this->partial("rapdv/ui/Input", [...]) to render another template
 * - $this->attributes([...]) to render HTML attributes
 * - $this->csrfField() to add the CSRF token to a form
 * - $this->beginContent() and $this->endContent("rapdv/ui/Nav", [...]) to wrap HTML with another template
 */
final class View {
  public const FRAMEWORK_PREFIX = "rapdv/";
  private const VIEWS_FOLDER = "server/views";
  private const TEMPLATE_EXTENSION = ".php";
  private const VALID_TEMPLATE_NAME = "#^[A-Za-z0-9_\\-]+(/[A-Za-z0-9_\\-]+)*$#";
  private const VALID_ATTRIBUTE_NAME = "/^[a-zA-Z_:@][-a-zA-Z0-9_:.@]*$/";

  /**
   * @param array<string, mixed> $data Variables available in the template
   */
  public static function render(string $template, array $data = []): string {
    $view = new self();
    return $view->partial($template, $data);
  }

  /**
   * @param array<string, mixed> $data Variables available in the template
   */
  public function partial(string $template, array $data = []): string {
    return $this->renderFile(self::getTemplatePath($template), $data);
  }

  /**
   * Starts capturing HTML, which is passed as $content to the template given to endContent()
   */
  public function beginContent(): void {
    ob_start();
  }

  /**
   * Renders the template with the HTML captured since beginContent() as $content
   *
   * @param array<string, mixed> $data
   */
  public function endContent(string $template, array $data = []): string {
    $content = (string) ob_get_clean();
    return $this->partial($template, [...$data, "content" => $content]);
  }

  /**
   * Escapes text, so it can be safely used in HTML content and attributes
   */
  public function e(mixed $value): string {
    if ($value === null || is_bool($value)) {
      return "";
    }
    if ($value instanceof \DateTimeInterface) {
      $value = $value->format(\DateTimeInterface::ATOM);
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, "UTF-8");
  }

  /**
   * Renders HTML attributes. Null and false values are skipped, true renders the attribute name only.
   *
   * @param array<string, mixed> $attributes
   */
  public function attributes(array $attributes): string {
    $html = "";
    foreach ($attributes as $name => $value) {
      if ($value === null || $value === false || preg_match(self::VALID_ATTRIBUTE_NAME, (string) $name) !== 1) {
        continue;
      }
      $html .= $value === true ? " " . $name : " " . $name . "=\"" . $this->e($value) . "\"";
    }
    return $html;
  }

  /**
   * Hidden input with the CSRF token, needed by every form sending data
   */
  public function csrfField(): string {
    return "<input type=\"hidden\" name=\"" . Csrf::FIELD_NAME . "\" value=\"" . Csrf::PLACEHOLDER . "\">";
  }

  public static function getTemplatePath(string $template): string {
    if (preg_match(self::VALID_TEMPLATE_NAME, $template) !== 1) {
      throw new \InvalidArgumentException("Invalid template name: " . $template);
    }

    $isFrameworkTemplate = str_starts_with($template, self::FRAMEWORK_PREFIX);
    $path = $isFrameworkTemplate
      ? Paths::framework(self::VIEWS_FOLDER . "/" . substr($template, strlen(self::FRAMEWORK_PREFIX)) . self::TEMPLATE_EXTENSION)
      : Paths::project(self::VIEWS_FOLDER . "/" . $template . self::TEMPLATE_EXTENSION);

    if (!is_file($path)) {
      throw new \RuntimeException("Template not found: " . $template . " (" . $path . ")");
    }
    return $path;
  }

  /**
   * @param array<string, mixed> $templateData
   */
  private function renderFile(string $templatePath, array $templateData): string {
    $outputLevel = ob_get_level();
    ob_start();
    try {
      (function () use ($templatePath, $templateData): void {
        extract($templateData, EXTR_SKIP);
        include $templatePath;
      })();
      return (string) ob_get_clean();
    } catch (\Throwable $error) {
      while (ob_get_level() > $outputLevel) {
        ob_end_clean();
      }
      throw $error;
    }
  }
}
