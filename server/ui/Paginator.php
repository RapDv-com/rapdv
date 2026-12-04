<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Ui;

use RapDv\Server\Request;
use RapDv\System\Env;

/**
 * Splits lists into pages, e.g. /users?page=2
 */
final class Paginator {
  public const ITEMS_PER_PAGE = 20;
  public const KEY_PAGE = "page";
  private const MAX_PAGES_NEARBY = 3;
  private const FIRST_PAGE = 1;
  private const SPACING_START = " me-3";
  private const SPACING_END = " ms-3";

  public static function getFromPosition(Request $req, int $itemsCount, int $itemsPerPage = self::ITEMS_PER_PAGE, string $keyPage = self::KEY_PAGE): int {
    return $itemsPerPage * (self::getCurrentPage($req, $itemsCount, $itemsPerPage, $keyPage) - self::FIRST_PAGE);
  }

  /**
   * Links to nearby pages, and to the first and the last page
   *
   * @param string[] $removeParams Query parameters removed from links
   * @return PaginatorLink[]
   */
  public static function getLinks(Request $req, int $itemsCount, int $itemsPerPage = self::ITEMS_PER_PAGE, string $keyPage = self::KEY_PAGE, array $removeParams = []): array {
    $totalPages = self::getTotalPages($itemsCount, $itemsPerPage);
    $currentPage = self::getCurrentPage($req, $itemsCount, $itemsPerPage, $keyPage);
    $startPage = max($currentPage - self::MAX_PAGES_NEARBY, self::FIRST_PAGE);
    $lastPage = min($currentPage + self::MAX_PAGES_NEARBY, $totalPages);

    $query = $req->query;
    foreach ($removeParams as $param) {
      unset($query[$param]);
    }
    $baseUrl = rtrim((string) Env::get("BASE_URL", ""), "/") . $req->path;

    $links = [];
    if ($startPage !== self::FIRST_PAGE) {
      $spacing = $startPage === self::FIRST_PAGE + 1 ? "" : self::SPACING_START;
      $links[] = self::createLink(self::FIRST_PAGE, $currentPage, $spacing, $baseUrl, $query, $keyPage);
    }
    for ($page = $startPage; $page <= $lastPage; $page++) {
      $links[] = self::createLink($page, $currentPage, "", $baseUrl, $query, $keyPage);
    }
    if ($lastPage !== $totalPages) {
      $spacing = $lastPage === $totalPages - 1 ? "" : self::SPACING_END;
      $links[] = self::createLink($totalPages, $currentPage, $spacing, $baseUrl, $query, $keyPage);
    }
    return $links;
  }

  public static function getTotalPages(int $itemsCount, int $itemsPerPage = self::ITEMS_PER_PAGE): int {
    return max((int) ceil(max($itemsCount, 0) / $itemsPerPage), self::FIRST_PAGE);
  }

  private static function getCurrentPage(Request $req, int $itemsCount, int $itemsPerPage, string $keyPage): int {
    $requestedPage = filter_var($req->query[$keyPage] ?? null, FILTER_VALIDATE_INT);
    $page = $requestedPage === false ? self::FIRST_PAGE : $requestedPage;
    return min(max($page, self::FIRST_PAGE), self::getTotalPages($itemsCount, $itemsPerPage));
  }

  /**
   * @param array<string, mixed> $query
   */
  private static function createLink(int $page, int $currentPage, string $spacingClass, string $baseUrl, array $query, string $keyPage): PaginatorLink {
    unset($query[$keyPage]);
    if ($page !== self::FIRST_PAGE) {
      $query[$keyPage] = $page;
    }
    $url = count($query) > 0 ? $baseUrl . "?" . http_build_query($query) : $baseUrl;
    return new PaginatorLink($page, $url, $page === $currentPage, $spacingClass);
  }
}
