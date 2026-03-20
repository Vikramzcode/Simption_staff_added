<?php

declare(strict_types=1);

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\Models\UserSession;
use App\Modules\Security\Models\SecuritySetting;
use App\Modules\Security\Services\GeoFenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GeoFenceController extends Controller
{
    public function branding(Request $request): JsonResponse
    {
        $tenant = tenant();

        return response()->json([
            'name' => (string) ($tenant?->name ?? 'Simption School'),
            'logo_url' => $tenant?->getLogoUrl(),
            'tenant_id' => (string) ($tenant?->id ?? ''),
            'session_id' => $request->session()->getId(),
        ]);
    }

    public function challenge(Request $request): JsonResponse
    {
        $challengeId = Str::random(48);
        $nonce       = Str::random(32);

        Cache::put(
            $this->challengeCacheKey($challengeId),
            [
                'tenant_id' => tenant('id'),
                'nonce' => $nonce,
                'session_id' => $request->session()->getId(),
                'ua_hash' => $this->userAgentHash($request),
                'created_at' => now()->timestamp,
            ],
            now()->addMinutes(3)
        );

        return response()->json([
            'challenge_id' => $challengeId,
            'nonce' => $nonce,
            'expires_in_seconds' => 180,
        ]);
    }

    public function check(Request $request, GeoFenceService $geoFenceService): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'string', 'min:20'],
            'nonce' => ['required', 'string', 'min:20'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:2000'],
            'captured_at_ms' => ['required', 'integer', 'min:1'],
        ]);

        $challenge = Cache::get($this->challengeCacheKey((string) $validated['challenge_id']));

        if (! is_array($challenge)) {
            return response()->json([
                'allow' => false,
                'message' => 'Location verification challenge expired. Reload the page and try again.',
            ], 200);
        }

        if (($challenge['nonce'] ?? null) !== (string) $validated['nonce']) {
            return response()->json([
                'allow' => false,
                'message' => 'Invalid location challenge token.',
            ], 200);
        }

        if (($challenge['session_id'] ?? null) !== $request->session()->getId()) {
            return response()->json([
                'allow' => false,
                'message' => 'Location challenge does not belong to this session.',
            ], 200);
        }

        if (($challenge['ua_hash'] ?? null) !== $this->userAgentHash($request)) {
            return response()->json([
                'allow' => false,
                'message' => 'Browser signature mismatch for location verification.',
            ], 200);
        }

        $capturedAtMs = (int) $validated['captured_at_ms'];
        $nowMs        = (int) floor(microtime(true) * 1000);

        if (abs($nowMs - $capturedAtMs) > 30000) {
            return response()->json([
                'allow' => false,
                'message' => 'Location capture is stale. Please retry.',
            ], 200);
        }

        $latitude  = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $accuracy  = isset($validated['accuracy_meters']) ? (float) $validated['accuracy_meters'] : null;
        $result    = $geoFenceService->evaluate($latitude, $longitude);

        $settings    = SecuritySetting::getCurrent();
        $maxAccuracy = (int) ($settings->geofence_max_accuracy_meters ?? 120);

        if ($accuracy !== null && $accuracy > $maxAccuracy) {
            Cache::forget($this->challengeCacheKey((string) $validated['challenge_id']));

            return response()->json([
                'allow' => false,
                'message' => 'Location precision is too low. Move to an open area and try again.',
                'required_accuracy_meters' => $maxAccuracy,
                'reported_accuracy_meters' => (int) round($accuracy),
            ], 200);
        }

        if (! $result['allowed']) {
            Cache::forget($this->challengeCacheKey((string) $validated['challenge_id']));

            return response()->json([
                'allow' => false,
                'message' => $result['message'],
                'distance_meters' => $result['distance_meters'],
                'radius_meters' => $result['radius_meters'],
            ], 200);
        }

        $captureId = Str::random(48);

        Cache::forget($this->challengeCacheKey((string) $validated['challenge_id']));

        Cache::put(
            $this->captureCacheKey($captureId),
            [
                'tenant_id' => tenant('id'),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'accuracy_meters' => $accuracy,
                'distance_meters' => $result['distance_meters'],
                'radius_meters' => $result['radius_meters'],
                'allowed' => true,
                'session_id' => $request->session()->getId(),
                'ua_hash' => $this->userAgentHash($request),
                'captured_at_ms' => $capturedAtMs,
                'created_at' => now()->toDateTimeString(),
            ],
            now()->addMinutes(10)
        );

        return response()->json([
            'allow' => true,
            'capture_id' => $captureId,
            'message' => $result['message'],
            'distance_meters' => $result['distance_meters'],
            'radius_meters' => $result['radius_meters'],
            'accuracy_meters' => $accuracy,
        ]);
    }

    public function ping(Request $request, GeoFenceService $geoFenceService): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['allow' => false, 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:2000'],
        ]);

        $session = UserSession::query()
            ->where('user_id', Auth::id())
            ->where('session_id', $request->session()->getId())
            ->whereNull('logged_out_at')
            ->latest('logged_in_at')
            ->first();

        if (! $session) {
            return response()->json(['allow' => false, 'message' => 'Session not found'], 401);
        }

        $latitude  = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $accuracy  = isset($validated['accuracy_meters']) ? (float) $validated['accuracy_meters'] : null;

        $zone = $geoFenceService->evaluate($latitude, $longitude);

        $settings = SecuritySetting::getCurrent();
        $maxAccuracy = (int) ($settings->geofence_max_accuracy_meters ?? 120);

        if ($accuracy !== null && $accuracy > $maxAccuracy) {
            return response()->json([
                'allow' => false,
                'message' => 'Location precision too low during active session.',
                'required_accuracy_meters' => $maxAccuracy,
                'reported_accuracy_meters' => (int) round($accuracy),
            ], 423);
        }

        if (! $zone['allowed']) {
            $this->invalidateSession($session, $request, 'Geofence breach detected during active session.');

            return response()->json([
                'allow' => false,
                'message' => 'Location moved outside the allowed zone. Session has been closed.',
            ], 423);
        }

        $baselineLat = $session->login_latitude ?? $latitude;
        $baselineLng = $session->login_longitude ?? $longitude;
        $drift       = $geoFenceService->distanceMeters((float) $baselineLat, (float) $baselineLng, $latitude, $longitude);

        $maxDrift = (int) ($settings->geofence_max_drift_meters ?? 750);

        if ($drift > $maxDrift) {
            $this->invalidateSession($session, $request, 'Location drift exceeded safe threshold.');

            return response()->json([
                'allow' => false,
                'message' => 'Significant location drift detected. Session has been closed for security.',
                'drift_meters' => (int) round($drift),
                'max_drift_meters' => $maxDrift,
            ], 423);
        }

        $session->forceFill([
            'login_latitude' => $session->login_latitude ?? $latitude,
            'login_longitude' => $session->login_longitude ?? $longitude,
            'last_latitude' => $latitude,
            'last_longitude' => $longitude,
            'last_geo_accuracy_meters' => $accuracy,
            'last_geo_checked_at' => now(),
            'last_activity_at' => now(),
        ])->save();

        return response()->json([
            'allow' => true,
            'message' => 'Location heartbeat accepted.',
            'drift_meters' => (int) round($drift),
        ]);
    }

    private function invalidateSession(UserSession $session, Request $request, string $reason): void
    {
        $session->forceFill([
            'logged_out_at' => now(),
            'last_activity_at' => now(),
        ])->save();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        activity()
            ->withProperties([
                'session_id' => $session->session_id,
                'reason' => $reason,
            ])
            ->log('geo_session_terminated');
    }

    private function challengeCacheKey(string $challengeId): string
    {
        return 'auth:geo:challenge:' . tenant('id') . ':' . $challengeId;
    }

    private function captureCacheKey(string $captureId): string
    {
        return 'auth:geo:capture:' . tenant('id') . ':' . $captureId;
    }

    private function userAgentHash(Request $request): string
    {
        return hash('sha256', (string) $request->userAgent());
    }
}
