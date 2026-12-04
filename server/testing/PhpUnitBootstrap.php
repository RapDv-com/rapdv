<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

/**
 * Prepares the app for tests run with PHPUnit, see phpunit.xml in the app
 */

require_once __DIR__ . "/../Boot.php";

RapDv\Boot::prepare(dirname(__DIR__, 4));
