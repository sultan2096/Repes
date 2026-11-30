<?php

namespace App\Support;

class Repes
{
    public static function offer(): string
    {
        return config('repes.offer', 'complete');
    }

    public static function enabled(string $feature): bool
    {
        if ($feature === 'surveillance') {
            return (bool) config('repes.surveillance_enabled', false);
        }

        return in_array($feature, config('repes.offers.'.static::offer(), []), true);
    }

    public static function features(): array
    {
        $features = config('repes.offers.'.static::offer(), []);
        if (static::enabled('surveillance')) {
            $features[] = 'surveillance';
        }

        return array_values(array_unique($features));
    }
}
