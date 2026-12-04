<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Types;

use RapDv\Text\TextUtils;

final class SelectOptions {
  private const PLEASE_SELECT = "Please select";
  private const PLEASE_SELECT_OR_TYPE = "Please select, you can type it";
  private const ALL = "All";

  /**
   * @return Option[]
   */
  public static function getCurrencies(): array {
    $options = [new Option("", self::PLEASE_SELECT, true)];
    foreach (Currency::getCurrencies() as $currency) {
      $options[] = new Option($currency->code, $currency->name . " (" . $currency->code . ")");
    }
    return $options;
  }

  /**
   * @param string[] $supportedCountryCodes
   * @return Option[]
   */
  public static function getCountries(array $supportedCountryCodes = []): array {
    $options = [new Option("", self::PLEASE_SELECT_OR_TYPE, true)];
    foreach (CountriesList::getCountriesAsJson() as $country) {
      if (count($supportedCountryCodes) > 0 && !in_array($country["countryCode"], $supportedCountryCodes, true)) {
        continue;
      }
      $options[] = new Option($country["countryCode"], $country["countryName"]);
    }
    return $options;
  }

  /**
   * @return Option[]
   */
  public static function getUsaStates(): array {
    $options = [new Option("", self::PLEASE_SELECT_OR_TYPE, true)];
    foreach (CountriesList::getUsaStatesAsJson() as $state) {
      $options[] = new Option($state["code"], $state["name"]);
    }
    return $options;
  }

  /**
   * @return Option[]
   */
  public static function getEuCountries(): array {
    return self::getCountries(CountriesList::getEuCountriesList());
  }

  /**
   * @param string[] $values
   * @return Option[]
   */
  public static function getFromValues(array $values): array {
    return [new Option("", self::PLEASE_SELECT, true), ...self::getOptionsFromValues($values)];
  }

  /**
   * @param string[] $values
   * @return Option[]
   */
  public static function getFromValuesOptional(array $values): array {
    return [new Option("", self::ALL), ...self::getOptionsFromValues($values)];
  }

  /**
   * @param string[] $values
   * @return Option[]
   */
  private static function getOptionsFromValues(array $values): array {
    return array_map(static fn (string $value): Option => new Option($value, TextUtils::toTitleCase($value, true)), array_values($values));
  }
}
