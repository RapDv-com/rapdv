<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Files;

/**
 * Resizes and converts images with the GD extension
 */
final class ImageProcessor {
  public const DEFAULT_MAX_SIZE_PX = 2000;
  private const QUALITY = 85;
  private const PNG_COMPRESSION = 6;
  private const EXIF_ORIENTATION_ROTATIONS = [3 => 180, 6 => -90, 8 => 90];

  public function processUploadedImage(string $filePath, int $maxSizePx = self::DEFAULT_MAX_SIZE_PX, bool $cropToSquare = false, string $format = "jpeg"): ImageInfo {
    $content = file_get_contents($filePath);
    $image = $content !== false ? @imagecreatefromstring($content) : false;
    if ($image === false) {
      throw new \InvalidArgumentException("Couldn't read image.");
    }

    $image = $this->rotateFromExif($image, $filePath);
    $image = $this->resize($image, $maxSizePx, $cropToSquare);

    $outputPath = $filePath . "-proc." . $format;
    $this->save($image, $outputPath, $format);
    imagedestroy($image);

    return new ImageInfo($outputPath, $format, "image/" . $format, (int) filesize($outputPath));
  }

  /**
   * Renders the image in a square of the given size, cropping it if needed
   */
  public function createSquare(string $content, int $sizePx, string $format): string {
    $image = @imagecreatefromstring($content);
    if ($image === false) {
      throw new \InvalidArgumentException("Couldn't read image.");
    }

    $square = $this->resizeToBox($image, $sizePx, $sizePx, true, true);
    ob_start();
    $this->output($square, null, $format);
    imagedestroy($square);
    return (string) ob_get_clean();
  }

  private function rotateFromExif(\GdImage $image, string $filePath): \GdImage {
    if (!function_exists("exif_read_data")) {
      return $image;
    }
    $exif = @exif_read_data($filePath);
    $rotation = self::EXIF_ORIENTATION_ROTATIONS[(int) ($exif["Orientation"] ?? 0)] ?? 0;
    if ($rotation === 0) {
      return $image;
    }
    $rotated = imagerotate($image, $rotation, 0);
    return $rotated !== false ? $rotated : $image;
  }

  private function resize(\GdImage $image, int $maxSizePx, bool $cropToSquare): \GdImage {
    return $this->resizeToBox($image, $maxSizePx, $maxSizePx, $cropToSquare, false);
  }

  /**
   * Fits the image inside the box, or covers the box when cropping, without enlarging small images
   */
  private function resizeToBox(\GdImage $image, int $boxWidth, int $boxHeight, bool $cover, bool $allowEnlargement): \GdImage {
    $width = imagesx($image);
    $height = imagesy($image);
    $scale = $cover ? max($boxWidth / $width, $boxHeight / $height) : min($boxWidth / $width, $boxHeight / $height);
    if (!$allowEnlargement) {
      $scale = min($scale, 1);
    }

    $scaledWidth = max(1, (int) round($width * $scale));
    $scaledHeight = max(1, (int) round($height * $scale));
    $targetWidth = $cover ? min($scaledWidth, $boxWidth) : $scaledWidth;
    $targetHeight = $cover ? min($scaledHeight, $boxHeight) : $scaledHeight;
    if ($targetWidth === $width && $targetHeight === $height) {
      return $image;
    }

    $sourceWidth = (int) round($targetWidth / $scale);
    $sourceHeight = (int) round($targetHeight / $scale);
    $sourceX = (int) round(($width - $sourceWidth) / 2);
    $sourceY = (int) round(($height - $sourceHeight) / 2);

    $resized = imagecreatetruecolor($targetWidth, $targetHeight);
    imagealphablending($resized, false);
    imagesavealpha($resized, true);
    imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
    imagecopyresampled($resized, $image, 0, 0, $sourceX, $sourceY, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
    imagedestroy($image);
    return $resized;
  }

  private function save(\GdImage $image, string $outputPath, string $format): void {
    if (!$this->output($image, $outputPath, $format)) {
      throw new \RuntimeException("Couldn't save image as " . $format . ".");
    }
  }

  private function output(\GdImage $image, ?string $outputPath, string $format): bool {
    imagesavealpha($image, true);
    return match ($format) {
      "webp" => imagewebp($image, $outputPath, self::QUALITY),
      "png" => imagepng($image, $outputPath, self::PNG_COMPRESSION),
      "jpg", "jpeg" => imagejpeg($image, $outputPath, self::QUALITY),
      default => throw new \InvalidArgumentException("Unsupported image format: " . $format)
    };
  }
}
