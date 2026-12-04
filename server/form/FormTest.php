<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Form;

use PHPUnit\Framework\TestCase;
use RapDv\Server\Request;
use RapDv\View\View;

final class FormTest extends TestCase {
  public function testValidatesRulesFromFormHtml(): void {
    $req = Request::create("POST", "/", ["email" => "wrong", "age" => "15", "name" => "Jo"]);
    $html = "<form name=\"main\">"
      . View::render("rapdv/ui/Input", ["type" => "email", "name" => "email", "required" => true])
      . View::render("rapdv/ui/Input", ["type" => "number", "name" => "age", "min" => 18])
      . View::render("rapdv/ui/Input", ["type" => "text", "name" => "name", "minLength" => 3])
      . View::render("rapdv/ui/Input", ["type" => "text", "name" => "locked", "readOnly" => true, "required" => true])
      . "</form>";

    $params = Form::getParams($req, $html, "main");

    $this->assertFalse($params->success);
    $this->assertSame([
      "'Email' needs to be a valid email.",
      "'Age' needs to be at least 18.",
      "'Name' needs to be at least 3 characters long."
    ], $req->getFlashMessages()["errors"]);
    $this->assertSame("15", $params->form->getValue("age"));
  }

  public function testAcceptsValidValues(): void {
    $req = Request::create("POST", "/", ["email" => "user@example.com"]);
    $html = "<form>" . View::render("rapdv/ui/Input", ["type" => "email", "name" => "email", "required" => true]) . "</form>";

    $this->assertTrue(Form::getParams($req, $html)->success);
  }
}
