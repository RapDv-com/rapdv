<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Server;

use RapDv\ReqType;

final class Router {
  /** @var Route[] */
  private array $routes = [];

  /**
   * @param \Closure(Request, Response): void $handler
   */
  public function add(ReqType $method, string $path, \Closure $handler): void {
    $this->routes[] = new Route($method, $path, $handler);
  }

  /**
   * Finds the first route matching the request, and sets URL parameters in the request
   */
  public function findRoute(Request $req): ?Route {
    foreach ($this->routes as $route) {
      $params = $route->match($req->method, $req->path);
      if ($params !== null) {
        $req->params = $params;
        return $route;
      }
    }
    return null;
  }

  /**
   * @return Route[]
   */
  public function getRoutes(): array {
    return $this->routes;
  }
}
