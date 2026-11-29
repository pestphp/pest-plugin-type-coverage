<?php

declare(strict_types=1);

namespace Pest\TypeCoverage\Support;

/**
 * @internal
 */
final class TotalCoverage
{
    /**
     * Averages the coverage of the analysed files; with no file analysed, nothing is uncovered.
     *
     * @param  array<array-key, mixed>  $percentages
     */
    public static function average(array $percentages): float
    {
        if ($percentages === []) {
            return 100.0;
        }

        return array_sum($percentages) / count($percentages);
    }

    /**
     * Rounds the total coverage to the given precision, without rounding up to 100 while it is below 100.
     */
    public static function round(float $coverage, int $precision): float
    {
        $rounded = round($coverage, $precision);

        if ($coverage < 100 && $rounded >= 100) {
            return 100 - 10 ** -$precision;
        }

        return $rounded;
    }
}
