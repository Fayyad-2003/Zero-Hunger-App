<?php

namespace App\Support;

/**
 * Plain PHP geometry: SQLite has no sin/cos, so distances are worked
 * out here rather than in SQL.
 */
class Geo
{
    public const EARTH_RADIUS_KM = 6371.0;

    /** Great-circle distance in kilometres (Haversine). */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(min(1.0, sqrt($a)));
    }

    /**
     * About 1 km of precision: enough to say "near you" without
     * giving away the exact pickup point before a claim.
     */
    public static function approximate(float $degrees): float
    {
        return round($degrees, 2);
    }

    /**
     * A latitude/longitude box that holds every point within $radiusKm,
     * so SQL can narrow the rows before the exact check in PHP.
     *
     * @return array{minLat: float, maxLat: float, minLng: float, maxLng: float}
     */
    public static function boundingBox(float $lat, float $lng, float $radiusKm): array
    {
        $dLat = rad2deg($radiusKm / self::EARTH_RADIUS_KM);
        $cos = cos(deg2rad($lat));
        $dLng = $cos > 0.01 ? rad2deg($radiusKm / (self::EARTH_RADIUS_KM * $cos)) : 180.0;

        return [
            'minLat' => max(-90.0, $lat - $dLat),
            'maxLat' => min(90.0, $lat + $dLat),
            'minLng' => max(-180.0, $lng - $dLng),
            'maxLng' => min(180.0, $lng + $dLng),
        ];
    }
}
