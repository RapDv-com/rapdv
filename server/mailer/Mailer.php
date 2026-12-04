<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Mailer;

use PHPMailer\PHPMailer\PHPMailer;
use RapDv\System\Console;
use RapDv\System\Env;
use RapDv\Types\Types;

final class Mailer {
  private const DEBUG = false;
  private const SEND_EMAILS_IF_NOT_PROD = false;
  private const DEFAULT_SMTP_PORT = 465;
  private const EXCLUDED_PHRASES = [
    "example.com",
    "example.org",
    "example.net",
    "example.pl",
    "example.com.pl",
    "example.co.uk",
    "example.com.au",
    "@test.com",
    "@test.co.uk",
    "@test.com.au",
    "@test.net",
    "@test.pl"
  ];

  /** @var \Closure|null fn(string $subject, string[] $to, string[] $cc, string[] $bcc, string $from, ?string $replyTo, string $contentHtml) */
  private ?\Closure $onMailSentListener = null;

  /** @var \Closure|null fn(\Throwable $error, string $subject, string[] $to, string[] $cc, string[] $bcc, string $from, ?string $replyTo, string $contentHtml) */
  private ?\Closure $onMailSendErrorListener = null;

  public function __construct(
    private readonly string $name,
    private readonly string $email,
    private readonly string $login,
    private readonly string $password,
    private readonly string $host,
    private readonly string $port,
    private readonly bool $isProd,
    private readonly bool $checkIfEmailExists = false
  ) {
  }

  public function setOnMailSentListener(callable $onMailSentListener): void {
    $this->onMailSentListener = \Closure::fromCallable($onMailSentListener);
  }

  public function setOnMailSendErrorListener(callable $onMailSendErrorListener): void {
    $this->onMailSendErrorListener = \Closure::fromCallable($onMailSendErrorListener);
  }

  /**
   * @param string[] $emails
   * @return string[]
   */
  public function getExistingEmailAddresses(array $emails): array {
    return array_values(array_filter($emails, fn (string $email): bool => $this->doesEmailExist($email)));
  }

  /**
   * @param string[] $toEmails
   * @param string[] $ccEmails
   * @param string[] $bccEmails
   * @param MailAttachment[] $attachments
   */
  public function sendMail(
    string $subject,
    array $toEmails,
    array $ccEmails,
    array $bccEmails,
    string $fromEmail,
    ?string $replyTo,
    string $contentHtml,
    array $attachments = []
  ): void {
    if (count($toEmails) === 0 && count($ccEmails) === 0 && count($bccEmails) === 0) {
      throw new \InvalidArgumentException("You need to specify recipient email addresses.");
    }

    $existingToEmails = $this->getExistingEmailAddresses($toEmails);
    $existingCcEmails = $this->getExistingEmailAddresses($ccEmails);
    $existingBccEmails = $this->getExistingEmailAddresses($bccEmails);

    if (count($existingToEmails) + count($existingCcEmails) + count($existingBccEmails) === 0) {
      $isSingleRecipient = count($toEmails) + count($ccEmails) + count($bccEmails) === 1;
      throw new \InvalidArgumentException($isSingleRecipient ? "Specified email address is not valid." : "None of the specified email addresses are valid.");
    }

    $toEmails = $existingToEmails;
    $ccEmails = $existingCcEmails;
    $bccEmails = $existingBccEmails;

    if (self::DEBUG) {
      Console::info("Sent message to: " . implode(", ", $toEmails) . ". Subject: " . $subject . ". Content: " . $contentHtml);
    }

    if ($this->onMailSentListener !== null) {
      ($this->onMailSentListener)($subject, $toEmails, $ccEmails, $bccEmails, $fromEmail, $replyTo, $contentHtml);
    }

    if (!$this->isProd && !self::SEND_EMAILS_IF_NOT_PROD) {
      Console::info("-- Didn't really send email since we are not in production --");
      Console::info("From: " . $fromEmail);
      Console::info("To: " . implode(", ", $toEmails));
      Console::info("Cc: " . implode(", ", $ccEmails));
      Console::info("Bcc: " . implode(", ", $bccEmails));
      Console::info("Reply To: " . ($replyTo ?? ""));
      Console::info("Subject: " . $subject);
      Console::info("Content: " . $contentHtml);
      return;
    }

    try {
      $this->sendWithSmtp($subject, $toEmails, $ccEmails, $bccEmails, $fromEmail, $replyTo, $contentHtml, $attachments);
    } catch (\Throwable $error) {
      Console::error("Can't send email. " . $error->getMessage());
      if ($this->onMailSendErrorListener !== null) {
        ($this->onMailSendErrorListener)($error, $subject, $toEmails, $ccEmails, $bccEmails, $fromEmail, $replyTo, $contentHtml);
      }
      throw new \RuntimeException("Can't send email. " . $error->getMessage(), 0, $error);
    }
  }

  /**
   * @param string[] $toEmails
   * @param string[] $ccEmails
   * @param string[] $bccEmails
   * @param MailAttachment[] $attachments
   */
  public function sendMailAsSupport(
    string $subject,
    array $toEmails,
    array $ccEmails,
    array $bccEmails,
    ?string $replyTo,
    string $contentHtml,
    array $attachments = []
  ): void {
    $fromEmail = "\"" . $this->name . "\" <" . $this->email . ">";
    $replyToEmail = Types::isTextDefined($replyTo) ? $replyTo : Env::get("SEND_REPLY_TO");
    $this->sendMail($subject, $toEmails, $ccEmails, $bccEmails, $fromEmail, $replyToEmail, $contentHtml, $attachments);
  }

  public function doesEmailExist(?string $email): bool {
    if ($email === null || trim($email) === "") {
      return false;
    }

    foreach (self::EXCLUDED_PHRASES as $excludedPhrase) {
      $position = strpos($email, $excludedPhrase);
      if ($position !== false && $position > 0) {
        return false;
      }
    }

    if (!$this->checkIfEmailExists) {
      return true;
    }

    try {
      $emailExistance = CheckEmail::doesEmailExist($email);
      return $emailExistance === EmailExistance::Exists || $emailExistance === EmailExistance::NotSure;
    } catch (\Throwable $error) {
      Console::error("Couldn't check email existance: " . $email);
      return false;
    }
  }

  /**
   * @param string[] $toEmails
   * @param string[] $ccEmails
   * @param string[] $bccEmails
   * @param MailAttachment[] $attachments
   */
  private function sendWithSmtp(
    string $subject,
    array $toEmails,
    array $ccEmails,
    array $bccEmails,
    string $fromEmail,
    ?string $replyTo,
    string $contentHtml,
    array $attachments
  ): void {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $this->host;
    $mail->Port = (int) ($this->port !== "" ? $this->port : self::DEFAULT_SMTP_PORT);
    $mail->SMTPAuth = $this->login !== "";
    $mail->Username = $this->login;
    $mail->Password = $this->password;
    $mail->SMTPSecure = Env::get("SEND_FROM_SECURE") === "false" ? "" : PHPMailer::ENCRYPTION_SMTPS;
    // Don't fail on invalid certificates, like the Node.js version of RapDv
    $mail->SMTPOptions = ["ssl" => ["verify_peer" => false, "verify_peer_name" => false, "allow_self_signed" => true]];
    $mail->CharSet = PHPMailer::CHARSET_UTF8;

    [$fromAddress, $fromName] = self::parseAddress($fromEmail);
    $mail->setFrom($fromAddress, $fromName);
    foreach ($toEmails as $email) {
      $mail->addAddress(...self::parseAddress($email));
    }
    foreach ($ccEmails as $email) {
      $mail->addCC(...self::parseAddress($email));
    }
    foreach ($bccEmails as $email) {
      $mail->addBCC(...self::parseAddress($email));
    }
    if (Types::isTextDefined($replyTo)) {
      $mail->addReplyTo(...self::parseAddress((string) $replyTo));
    }
    foreach ($attachments as $attachment) {
      $mail->addStringAttachment($attachment->content, $attachment->fileName, PHPMailer::ENCODING_BASE64, $attachment->mimeType);
    }

    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $contentHtml;
    $mail->send();
  }

  /**
   * Splits an address like "Support" <support@example.com> into the email and the name
   *
   * @return array{0: string, 1: string}
   */
  private static function parseAddress(string $address): array {
    if (preg_match("/^\\s*\"?([^\"<]*?)\"?\\s*<([^>]+)>\\s*$/", $address, $matches) === 1) {
      return [trim($matches[2]), trim($matches[1])];
    }
    return [trim($address), ""];
  }
}
