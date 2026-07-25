<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Resolves a pasted Google Maps link (full URL or a shortened
 * maps.app.goo.gl share link) into coordinates, so the lojista can just
 * paste whatever link the Google Maps app gives them instead of typing an
 * address by hand.
 */
class GoogleMapsLink
{
    /**
     * @return array{latitude: ?float, longitude: ?float}
     */
    public static function resolve(string $url): array
    {
        $finalUrl = self::followRedirects($url);

        return self::extractCoordinates($finalUrl) ?? ['latitude' => null, 'longitude' => null];
    }

    protected static function followRedirects(string $url): string
    {
        try {
            // Short links (maps.app.goo.gl) carry no coordinates at all --
            // only the fully-resolved URL does. A plain GET with redirects
            // followed (Http's default) gets us there; a short timeout
            // keeps a slow/unreachable link from hanging the save action.
            $response = Http::timeout(5)->get($url);

            return (string) $response->effectiveUri();
        } catch (Throwable) {
            return $url;
        }
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    protected static function extractCoordinates(string $url): ?array
    {
        $patterns = [
            '/@(-?\d+\.\d+),(-?\d+\.\d+)/',       // .../place/Name/@-23.5613,-46.6565,17z/...
            '/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/',    // .../data=...!3d-23.5613!4d-46.6565...
            '/[?&]q=(-?\d+\.\d+),(-?\d+\.\d+)/',   // .../maps?q=-23.5613,-46.6565
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return ['latitude' => (float) $matches[1], 'longitude' => (float) $matches[2]];
            }
        }

        return null;
    }
}
