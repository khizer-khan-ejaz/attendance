<?php
namespace App\Services;

class GeoService {
    /** Distance in meters between two GPS points (haversine). */
    public static function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float {
        $R = 6371000;
        $phi1 = deg2rad($lat1); $phi2 = deg2rad($lat2);
        $dphi = deg2rad($lat2 - $lat1);
        $dlam = deg2rad($lng2 - $lng1);
        $a = sin($dphi / 2) ** 2 + cos($phi1) * cos($phi2) * sin($dlam / 2) ** 2;
        return 2 * $R * asin(sqrt($a));
    }

    public static function withinRadius(float $lat1, float $lng1, float $lat2, float $lng2, int $radius): bool {
        return self::distanceMeters($lat1, $lng1, $lat2, $lng2) <= $radius;
    }
}
