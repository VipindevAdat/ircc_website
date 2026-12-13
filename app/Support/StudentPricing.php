<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * Student participant pricing. Values come from the admin settings table;
 * config/ircc.php is only the fallback when a setting row is missing or blank.
 */
class StudentPricing
{
    public const EARLY = 'student_price_early';
    public const REGULAR = 'student_price_regular';
    public const REGULAR_STARTS_AT = 'student_regular_pricing_starts_at';

    public static function early(): float
    {
        return self::price(self::EARLY, 'ircc.student_price_early', 150.00);
    }

    public static function regular(): float
    {
        return self::price(self::REGULAR, 'ircc.student_price_regular', 200.00);
    }

    /** Moment (app timezone) from which the regular student price applies. */
    public static function regularStartsAt(): Carbon
    {
        $raw = self::raw(self::REGULAR_STARTS_AT);
        $value = ($raw !== null && trim($raw) !== '')
            ? $raw
            : config('ircc.student_regular_pricing_starts_at', '2026-04-01 00:00:00');

        try {
            return Carbon::parse($value, config('app.timezone'));
        } catch (\Throwable $e) {
            return Carbon::parse('2026-04-01 00:00:00', config('app.timezone'));
        }
    }

    private static function price(string $code, string $configKey, float $default): float
    {
        $raw = self::raw($code);
        if ($raw !== null && trim($raw) !== '' && is_numeric($raw)) {
            return (float) $raw;
        }

        return (float) config($configKey, $default);
    }

    private static function raw(string $code): ?string
    {
        $value = optional(Setting::where('code', $code)->first())->value;

        return $value === null ? null : (string) $value;
    }
}
