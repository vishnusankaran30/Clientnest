<?php

namespace App\Support;

/**
 * Turns a user-agent string into a short label like "Chrome on Windows".
 * Display only: user agents can be faked, so never use this for security decisions.
 */
class DeviceName
{
    // Order matters: Edge and Opera also say "Chrome", and Chrome also says "Safari".
    private const BROWSERS = [
        'Edg' => 'Edge',
        'OPR' => 'Opera',
        'Firefox' => 'Firefox',
        'Chrome' => 'Chrome',
        'Safari' => 'Safari',
    ];

    // Android also says "Linux", and iPhones say "Mac OS".
    private const SYSTEMS = [
        'Windows' => 'Windows',
        'Android' => 'Android',
        'iPhone' => 'iPhone',
        'iPad' => 'iPad',
        'Mac OS' => 'macOS',
        'Linux' => 'Linux',
    ];

    public static function from(?string $userAgent): string
    {
        $browser = self::match((string) $userAgent, self::BROWSERS) ?? 'Unknown browser';
        $system = self::match((string) $userAgent, self::SYSTEMS) ?? 'unknown device';

        return $browser.' on '.$system;
    }

    /**
     * @param  array<string, string>  $map
     */
    private static function match(string $userAgent, array $map): ?string
    {
        foreach ($map as $needle => $label) {
            if (str_contains($userAgent, $needle)) {
                return $label;
            }
        }

        return null;
    }
}
