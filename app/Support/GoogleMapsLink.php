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
        return self::attempt($url) ?? ['latitude' => null, 'longitude' => null];
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    protected static function attempt(string $url, int $depth = 0): ?array
    {
        // Bounds the consent-redirect unwrap below -- never more than a
        // couple of hops in practice, this just guards against a pathological
        // redirect loop.
        if ($depth > 3) {
            return null;
        }

        try {
            // Short links (maps.app.goo.gl) carry no coordinates at all --
            // only the fully-resolved URL does. A plain GET with redirects
            // followed (Http's default) gets us there; a short timeout
            // keeps a slow/unreachable link from hanging the save action.
            $response = Http::timeout(5)->get($url);
        } catch (Throwable) {
            return null;
        }

        $finalUrl = (string) $response->effectiveUri();

        // Sharing a pin from the Google Maps app often produces a
        // maps.app.goo.gl link that Google routes through a cookie-consent
        // interstitial (consent.google.com) before the real maps URL --
        // when that happens, effectiveUri() is the interstitial page itself
        // (no coordinates anywhere in it), but it carries the real
        // destination in its own "continue" query param, so we unwrap and
        // resolve that instead of giving up.
        if (str_contains(parse_url($finalUrl, PHP_URL_HOST) ?? '', 'consent.google.')) {
            parse_str((string) parse_url($finalUrl, PHP_URL_QUERY), $query);

            if (! empty($query['continue'])) {
                return self::attempt($query['continue'], $depth + 1);
            }
        }

        // Most links resolve straight to a URL carrying the coordinates.
        // When they don't (some "share" links land on a place URL with no
        // @lat,lng segment in it), the page's own canonical/JS-embedded
        // links usually still have it, so the response body is a fallback,
        // not the first thing we check.
        return self::extractCoordinates($finalUrl) ?? self::extractCoordinates((string) $response->body());
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    protected static function extractCoordinates(string $haystack): ?array
    {
        $patterns = [
            '/@(-?\d+\.\d+),(-?\d+\.\d+)/',              // .../place/Name/@-23.5613,-46.6565,17z/...
            '/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/',           // .../data=...!3d-23.5613!4d-46.6565...
            '/[?&]q=(?:loc:)?(-?\d+\.\d+),(-?\d+\.\d+)/', // .../maps?q=-23.5613,-46.6565 or ?q=loc:-23.5613,-46.6565
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $haystack, $matches)) {
                return ['latitude' => (float) $matches[1], 'longitude' => (float) $matches[2]];
            }
        }

        return null;
    }
}
