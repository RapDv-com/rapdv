<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Database\Migrations;

use PHPUnit\Framework\TestCase;

final class DatabaseMigrationTest extends TestCase {
  private const LONG_TEXT_REPEATS = 20000;

  public function testSplitsStatementsButNotSemicolonsInStrings(): void {
    $statements = $this->splitSql("INSERT INTO `a` VALUES ('x;y', 'it''s; fine', 'back\\\\slash;');\nDELETE FROM `b`;");
    $this->assertSame(["INSERT INTO `a` VALUES ('x;y', 'it''s; fine', 'back\\\\slash;')", "DELETE FROM `b`"], $statements);
  }

  public function testSplitsStatementsWithLongStrings(): void {
    $longText = str_repeat("<p>Docs&nbsp;with; semicolons</p>\n", self::LONG_TEXT_REPEATS);
    $statements = $this->splitSql("INSERT INTO `versions` VALUES ('" . $longText . "');\nSELECT 1;");
    $this->assertCount(2, $statements);
    $this->assertStringContainsString($longText, $statements[0]);
  }

  public function testFindsSectionsOnlyOnTheirOwnLines(): void {
    $content = "-- UP\nINSERT INTO `versions` VALUES ('Each file has <code>-- UP</code> and <code>-- DOWN</code> sections');\r\n\r\n-- DOWN \r\nDELETE FROM `versions`;\n";
    $sections = (new \ReflectionMethod(DatabaseMigration::class, "parseMigration"))->invoke($this->createMigration(), $content);
    $this->assertSame("INSERT INTO `versions` VALUES ('Each file has <code>-- UP</code> and <code>-- DOWN</code> sections');", $sections["up"]);
    $this->assertSame("DELETE FROM `versions`;", $sections["down"]);
  }

  /**
   * @return string[]
   */
  private function splitSql(string $sql): array {
    return (new \ReflectionMethod(DatabaseMigration::class, "splitSql"))->invoke($this->createMigration(), $sql);
  }

  private function createMigration(): DatabaseMigration {
    return (new \ReflectionClass(DatabaseMigration::class))->newInstanceWithoutConstructor();
  }
}
