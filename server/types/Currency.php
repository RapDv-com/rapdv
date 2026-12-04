<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Types;

final class Currency {
  public const USD = "USD";
  public const EUR = "EUR";
  public const AUD = "AUD";
  public const GBP = "GBP";
  public const NZD = "NZD";
  public const PLN = "PLN";
  public const CAD = "CAD";
  public const JPY = "JPY";
  public const CZK = "CZK";
  public const DKK = "DKK";
  public const HUF = "HUF";
  public const RON = "RON";
  public const SEK = "SEK";
  public const CHF = "CHF";
  public const NOK = "NOK";
  public const TRY = "TRY";
  public const MXN = "MXN";
  public const THB = "THB";
  public const SGD = "SGD";
  public const AED = "AED";
  public const MYR = "MYR";
  public const ISK = "ISK";

  private const DEFAULT_CURRENCY = self::USD;
  private const NO_PRICE = "-";
  private const TOO_BIG_PRICE = "$$$";
  private const THOUSAND = 1000;
  private const SHORT_PRICE_UNITS = ["", "k", "M", "B"];

  public readonly string $code;

  public function __construct(
    string $code,
    public readonly string $countryCode2Letters,
    public readonly string $symbol,
    public readonly string $name,
    public readonly bool $isSymbolInFront
  ) {
    $this->code = strtoupper($code);
  }

  /**
   * @return Currency[]
   */
  public static function getCurrencies(): array {
    return [
      new self(self::USD, "US", "\$", "United States Dollar", true),
      new self(self::EUR, "EU", "€", "Euro", true),
      new self(self::EUR, "AT", "€", "Euro", true),
      new self(self::EUR, "BE", "€", "Euro", true),
      new self(self::EUR, "BG", "€", "Euro", true),
      new self(self::EUR, "HR", "€", "Euro", true),
      new self(self::EUR, "CY", "€", "Euro", true),
      new self(self::EUR, "EE", "€", "Euro", true),
      new self(self::EUR, "FI", "€", "Euro", true),
      new self(self::EUR, "FR", "€", "Euro", true),
      new self(self::EUR, "DE", "€", "Euro", true),
      new self(self::EUR, "GR", "€", "Euro", true),
      new self(self::EUR, "IE", "€", "Euro", true),
      new self(self::EUR, "IT", "€", "Euro", true),
      new self(self::EUR, "LV", "€", "Euro", true),
      new self(self::EUR, "LT", "€", "Euro", true),
      new self(self::EUR, "LU", "€", "Euro", true),
      new self(self::EUR, "MT", "€", "Euro", true),
      new self(self::EUR, "NL", "€", "Euro", true),
      new self(self::EUR, "PT", "€", "Euro", true),
      new self(self::EUR, "SK", "€", "Euro", true),
      new self(self::EUR, "SI", "€", "Euro", true),
      new self(self::EUR, "ES", "€", "Euro", true),
      new self(self::AED, "AE", "د.إ", "United Arab Emirates Dirham", true),
      new self(self::AUD, "AU", "A\$", "Australian Dollar", true),
      new self(self::CAD, "CA", "C\$", "Canadian Dollar", true),
      new self(self::CHF, "CH", "CHF", "Swiss Franc", true),
      new self(self::CZK, "CZ", "Kč", "Czech Koruna", false),
      new self(self::DKK, "DK", "kr", "Danish Krone", false),
      new self(self::GBP, "GB", "£", "Pound Sterling", true),
      new self(self::HUF, "HU", "Ft", "Hungarian Forint", false),
      new self(self::JPY, "JP", "¥", "Japanese Yen", false),
      new self(self::MXN, "MX", "Mex\$", "Mexican Peso", true),
      new self(self::MYR, "MY", "RM", "Malaysian Ringgit", true),
      new self(self::NOK, "NO", "kr", "Norwegian Krone", false),
      new self(self::NZD, "NZ", "NZ\$", "New Zealand Dollar", true),
      new self(self::PLN, "PL", "zł", "Polish Złoty", false),
      new self(self::RON, "RO", "lei", "Romanian Leu", false),
      new self(self::SEK, "SE", "kr", "Swedish Krona", false),
      new self(self::SGD, "SG", "SG\$", "Singapore Dollar", true),
      new self(self::THB, "TH", "฿", "Thai Baht", true),
      new self(self::TRY, "TR", "₺", "Turkish Lira", true),
      new self(self::ISK, "IS", "kr", "Icelandic Króna", false)
    ];
  }

  public static function findByCode(string $code): ?self {
    foreach (self::getCurrencies() as $currency) {
      if ($currency->code === $code) {
        return $currency;
      }
    }
    return null;
  }

  public static function addCommaAtThousands(mixed $price): ?string {
    if ($price === null || $price === "" || $price === 0) {
      return null;
    }
    return (string) preg_replace("/\\B(?=(\\d{3})+(?!\\d))/", ",", (string) $price);
  }

  /**
   * Shows a price stored as a safe value (in cents), e.g. 123456 -> $1,234.56
   */
  public static function showPriceAsText(?int $price, ?string $currencyCode, bool $hideTrailingZeros = false): string {
    if ($price === null) {
      return self::NO_PRICE;
    }

    $priceText = number_format(Money::toReadable($price), 2, ".", "");
    if ($hideTrailingZeros) {
      $priceText = (string) preg_replace("/\\.00$/", "", $priceText);
    }
    $priceText = self::addCommaAtThousands($priceText) ?? $priceText;

    if ($currencyCode === "") {
      return $priceText;
    }
    return self::addSymbol($priceText, $currencyCode);
  }

  /**
   * Shows a short price stored as a safe value (in cents), e.g. 12345600 -> $123k
   */
  public static function showPriceAsShortText(?int $price, ?string $currencyCode): string {
    if ($price === null) {
      return self::NO_PRICE;
    }

    $readablePrice = Money::toReadable(abs($price));
    $priceText = self::TOO_BIG_PRICE;
    foreach (self::SHORT_PRICE_UNITS as $power => $unit) {
      $unitSize = self::THOUSAND ** $power;
      if ($readablePrice < $unitSize * self::THOUSAND) {
        $priceText = (string) round($readablePrice / $unitSize) . $unit;
        break;
      }
    }

    return self::addSymbol($priceText, $currencyCode);
  }

  private static function addSymbol(string $priceText, ?string $currencyCode): string {
    $code = strtoupper($currencyCode !== null && $currencyCode !== "" ? $currencyCode : self::DEFAULT_CURRENCY);
    $currency = self::findByCode($code);
    if ($currency === null) {
      return $priceText;
    }
    return $currency->isSymbolInFront ? $currency->symbol . $priceText : $priceText . $currency->symbol;
  }
}
