<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shortlink;
use App\Models\Location;
use App\Models\Metadata;
use Stevebauman\Location\Facades\Location as LocationService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LinkRedirectController extends Controller
{
    public function index(Request $request, $short_code)
    {
        try {
            $shortlink = Shortlink::where('short_code', $short_code)->firstOrFail();

            if (!$shortlink->is_active) return response()->json(['error' => 'Shortlink ' . $short_code . ' is not active!'], 400);

            // Analytics must never stop the visitor from being redirected.
            try {
                $this->recordClick($shortlink, $request);

                $ipAddress = app()->environment('production')
                    ? $request->ip()
                    : $this->getRandomIpAddress();

                $this->upsertUniqueClick($shortlink, $ipAddress, $request);
            } catch (Exception $e) {
                Log::error('Failed to record click for shortlink ' . $shortlink->id . ': ' . $e->getMessage());
            }

            $props = collect();

            $metadatas = Metadata::where('shortlink_id', $shortlink->id);

            $metadatas->each(function ($item, $key) use ($props) {
                $props->put($item->meta_key, $item->meta_value);
            });

            return redirect($shortlink->target_url . '?' . http_build_query($props->toArray()));
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Shortlink not found'], 404);
        } catch (Exception $e) {
            Log::error('Unexpected error occurred while redirecting: ' . $e->getMessage());
            return response()->json(['error' => 'An unexpected error occurred.'], 500);
        }
    }

    private function recordClick(Shortlink $shortlink, Request $request)
    {

        if ($request->has('qr') && $request->input('qr') == 1) {
            $shortlink->increment('qr_scans');
        } else {
            $shortlink->increment('total_clicks');
        }

        $shortlink->clicksOverTime()->create([
            'ip_address' => $request->ip(),
            'referrer' => $request->header('referer'),
            'clicked_at' => now(),
        ]);
    }

    private function getRandomIpAddress()
    {
        $ipAddresses = [
            '98.220.20.182',
            '77.73.203.21',
            '67.199.248.14',
            '163.195.1.225',
            '151.101.192.144',
            '184.30.42.22',
            '47.246.136.156',
        ];

        $ip = $ipAddresses[array_rand($ipAddresses)];

        Log::info('Selected IP Address: ' . $ip);

        return $ip;
    }

    private function upsertUniqueClick(Shortlink $shortlink, $ipAddress, Request $request)
    {
        if (!$shortlink->uniqueClicks()->where('ip_address', $ipAddress)->exists()) {
            $shortlink->uniqueClicks()->create([
                'ip_address' => $ipAddress,
                'device' => 'Unknown',
                'browser' => 'Unknown',
                'referrer' => $request->header('referer'),
                'user_agent' => $request->header('User-Agent'),
            ]);

            $shortlink->increment('unique_clicks');

            $this->insertLocationData($shortlink, $ipAddress);
        }
    }

    private function insertLocationData(Shortlink $shortlink, $ipAddress)
    {
        $location = LocationService::get($ipAddress);

        if (!$location) {
            return;
        }

        // Locations belong to the link and its owner, not to the visitor.
        Location::create([
            'shortlink_id' => $shortlink->id,
            'user_id' => $shortlink->user_id,
            'ip_address' => $ipAddress,
            'driver' => $location->driver,
            'country_name' => $location->countryName,
            'country_code' => $location->countryCode,
            'region_code' => $location->regionCode,
            'region_name' => $location->regionName,
            'city_name' => $location->cityName,
            'zip_code' => $location->zipCode,
            'iso_code' => $location->isoCode,
            'postal_code' => $location->postalCode,
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'metro_code' => $location->metroCode,
            'area_code' => $location->areaCode,
            'timezone' => $location->timezone,
        ]);
    }
}
