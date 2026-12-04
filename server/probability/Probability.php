<?php

// Copyright (C) Konrad Gadzinowski

declare(strict_types=1);

namespace RapDv\Probability;

final class Probability {
  private const NO_ROUNDING = -1;

  public static function getRandom(float $min, float $max, int $precision = self::NO_ROUNDING): float {
    $random = mt_rand() / mt_getrandmax() * ($max - $min) + $min;
    return $precision < 0 ? $random : round($random, $precision);
  }

  public static function getRandomInt(int $min, int $max): int {
    return random_int($min, $max);
  }

  /**
   * @template T
   * @param T[] $elements
   * @return T|null
   */
  public static function getRandomElement(array $elements): mixed {
    if (count($elements) === 0) {
      return null;
    }
    $values = array_values($elements);
    return $values[random_int(0, count($values) - 1)];
  }

  /**
   * @template T
   * @param T[] $elements
   * @return T|null
   */
  public static function getRandomElementOrNull(array $elements): mixed {
    if (count($elements) === 0) {
      return null;
    }
    return self::getRandomElement([...array_values($elements), null]);
  }

  public static function getRandomDateInPast(int $minTimeSeconds = 0): \DateTimeImmutable {
    return new \DateTimeImmutable("@" . random_int($minTimeSeconds, max($minTimeSeconds, time())));
  }

  public static function getRandomDateInFuture(int $minTimeSeconds = 0): \DateTimeImmutable {
    return new \DateTimeImmutable("@" . (time() + random_int($minTimeSeconds, max($minTimeSeconds, time()))));
  }

  /**
   * @template T
   * @param T[] $source
   * @return T[]
   */
  public static function getRandomSubarray(int $size, array $source): array {
    if (count($source) === 0) {
      return [];
    }
    $values = array_values($source);
    shuffle($values);
    return array_slice($values, 0, min($size, count($values)));
  }

  /**
   * @param ProbabilityEntry[] $probabilities
   */
  public static function getItemWithProbability(array $probabilities): mixed {
    $totalWeight = array_sum(array_map(static fn (ProbabilityEntry $entry): float => $entry->probability, $probabilities));
    $randomNumber = self::getRandom(0, $totalWeight);
    $weightSum = 0;

    foreach ($probabilities as $entry) {
      $weightSum += $entry->probability;
      if ($randomNumber <= $weightSum) {
        return $entry->value;
      }
    }
    return null;
  }
}
