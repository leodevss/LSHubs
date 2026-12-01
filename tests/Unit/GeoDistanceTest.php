<?php

namespace Tests\Unit;

use App\Support\GeoDistance;
use PHPUnit\Framework\TestCase;

class GeoDistanceTest extends TestCase
{
    public function test_one_degree_of_latitude_is_about_111_km(): void
    {
        // A well-known ground truth independent of this class's own math:
        // one degree of latitude is ~111.19km everywhere on Earth, so this
        // validates the Haversine implementation against reality, not just
        // internal consistency.
        $km = GeoDistance::kmBetween(0, 0, 1, 0);

        $this->assertEqualsWithDelta(111.19, $km, 0.5);
    }

    public function test_same_point_is_zero_km(): void
    {
        $km = GeoDistance::kmBetween(-27.0, -48.0, -27.0, -48.0);

        $this->assertEqualsWithDelta(0.0, $km, 0.001);
    }
}
