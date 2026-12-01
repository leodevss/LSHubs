<?php

namespace Tests\Unit;

use App\Support\GoogleMapsLink;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleMapsLinkTest extends TestCase
{
    public function test_resolves_a_direct_url_with_at_coordinates(): void
    {
        Http::fake([
            'https://www.google.com/maps/*' => Http::response('', 200),
        ]);

        $result = GoogleMapsLink::resolve('https://www.google.com/maps/place/Loja/@-27.0123,-48.5678,17z');

        $this->assertSame(-27.0123, $result['latitude']);
        $this->assertSame(-48.5678, $result['longitude']);
    }

    public function test_resolves_a_q_param_url_with_loc_prefix(): void
    {
        // A dropped-pin share often comes back as "?q=loc:LAT,LNG" instead of
        // the plain "?q=LAT,LNG" the original regex expected.
        Http::fake([
            'https://maps.google.com/*' => Http::response('', 200),
        ]);

        $result = GoogleMapsLink::resolve('https://maps.google.com/maps?q=loc:-27.0123,-48.5678&z=17');

        $this->assertSame(-27.0123, $result['latitude']);
        $this->assertSame(-48.5678, $result['longitude']);
    }

    public function test_unwraps_a_google_consent_interstitial_before_giving_up(): void
    {
        // Sharing a pin from the Google Maps app often produces a short link
        // that Google routes through a cookie-consent page first -- that
        // page is a real 200 response with no coordinates in its own URL,
        // but it carries the real destination in its "continue" param.
        $realUrl = 'https://www.google.com/maps/place/Loja/@-27.0123,-48.5678,17z';

        Http::fake([
            'https://maps.app.goo.gl/*' => Http::response('', 302, [
                'Location' => 'https://consent.google.com/m?continue='.urlencode($realUrl).'&gl=BR',
            ]),
            'https://consent.google.com/*' => Http::response('<html>Antes de continuar...</html>', 200),
            'https://www.google.com/maps/*' => Http::response('', 200),
        ]);

        $result = GoogleMapsLink::resolve('https://maps.app.goo.gl/abc123');

        $this->assertSame(-27.0123, $result['latitude']);
        $this->assertSame(-48.5678, $result['longitude']);
    }

    public function test_falls_back_to_the_page_body_when_the_final_url_has_no_coordinates(): void
    {
        // Some "share" links land on a place URL with no @lat,lng segment,
        // but the page's own canonical link still carries it.
        Http::fake([
            'https://www.google.com/maps/place/Loja' => Http::response(
                '<html><head><link rel="canonical" href="https://www.google.com/maps/place/Loja/@-27.0123,-48.5678,17z"></head></html>',
                200
            ),
        ]);

        $result = GoogleMapsLink::resolve('https://www.google.com/maps/place/Loja');

        $this->assertSame(-27.0123, $result['latitude']);
        $this->assertSame(-48.5678, $result['longitude']);
    }

    public function test_returns_null_coordinates_when_nothing_matches(): void
    {
        Http::fake([
            'https://www.google.com/maps/*' => Http::response('<html>sem coordenadas aqui</html>', 200),
        ]);

        $result = GoogleMapsLink::resolve('https://www.google.com/maps/place/Loja');

        $this->assertNull($result['latitude']);
        $this->assertNull($result['longitude']);
    }
}
