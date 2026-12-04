<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Pages;

use RapDv\Database\System;
use RapDv\Database\User;
use RapDv\Database\UserRole;
use RapDv\Database\UserStatus;
use RapDv\Form\Form;
use RapDv\Server\FlashType;
use RapDv\Server\Request;
use RapDv\Server\Response;

use function RapDv\Ui\Input;
use function RapDv\Ui\SubmitForm;

/**
 * Shown on the first start, to create the admin account
 */
final class PageSetup {
  public static function render(Request $req, Response $res): string {
    return SubmitForm(title: "Create Admin account", submitText: "Create Account", center: true, children: [
      Input(name: "email", type: "email", req: $req, required: true)
    ]);
  }

  public static function finishSetup(Request $req, Response $res): ?string {
    $params = Form::getParams($req, self::render($req, $res));
    if (!$params->success) {
      return self::render($req, $res);
    }

    try {
      $email = (string) $params->form->getValue("email");
      User::createUserForAuthEmailCodes($email, true, "", "", UserRole::Admin, UserStatus::Live, "");

      $system = System::getSystem();
      $system->isSetupFinished = true;
      $system->save();
    } catch (\Throwable $error) {
      $req->flash(FlashType::Errors, $error);
      return self::render($req, $res);
    }

    $req->flash(FlashType::Success, "Setup is finished. Have fun with your app!");
    $res->redirect("/");
    return null;
  }
}
