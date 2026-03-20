<?php

declare(strict_types=1);

namespace App\Modules\Security\Services;

use App\Modules\Security\Models\SecuritySetting;

class GeoFenceService
{
    public function evaluate(float $latitude, float $longitude): array
    {
        $settings = SecuritySetting::getCurrent();

        if (! $settings->geofence_enabled) {
            return [
                'allowed' => false,
                'message' => 'Geo-fence protection is currently disabled by administrator settings.',
                'distance_meters' => null,
                'radius_meters' => (int) $settings->geofence_radius_meters,
            ];
        }

        $distance = $this->distanceMeters(
            $latitude,
            $longitude,
            (float) $settings->geofence_center_lat,
            (float) $settings->geofence_center_lng,
        );

        $radius = (int) $settings->geofence_radius_meters;

        if ($distance > $radius) {
            return [
                'allowed' => false,
                'message' => 'Login denied: your current location is outside the allowed school zone.',
                'distance_meters' => (int) round($distance),
                'radius_meters' => $radius,
            ];
        }

        return [
            'allowed' => true,
            'message' => 'Location verified. You are inside the allowed zone.',
            'distance_meters' => (int) round($distance),
            'radius_meters' => $radius,
        ];
    }

    public function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        return $this->haversineMeters($lat1, $lon1, $lat2, $lon2);
    }

    private function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
