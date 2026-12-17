<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shortlink;
use App\Models\Location;
use Stevebauman\Location\Facades\Location as LocationService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LinkRedirectController extends Controller
{
    /**
     * Why a link can't be followed: [HTTP status, heading, explanation].
     */
    private const UNAVAILABLE = [
        'missing' => [404, "This link doesn't exist", 'Check the address for typos, or ask whoever shared it for a new link.'],
        'paused' => [404, 'This link is paused', 'Its owner has turned it off for now. Try again later.'],
        'expired' => [410, 'This link has expired', 'It is no longer available. Ask whoever shared it for a new link.'],
        'error' => [500, 'Something went wrong', "We couldn't open this link. Please try again in a moment."],
    ];

    public function index(Request $request, $short_code)
    {
        try {
            $shortlink = Shortlink::where('short_code', $short_code)->first();

            if (!$shortlink) return $this->unavailable($request, 'missing');
            if ($shortlink->isExpired()) return $this->unavailable($request, 'expired');
            if (!$shortlink->is_active) return $this->unavailable($request, 'paused');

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

            return redirect()->away($shortlink->destinationUrl());
        } catch (Exception $e) {
            Log::error('Unexpected error occurred while redirecting: ' . $e->getMessage());
            return $this->unavailable($request, 'error');
        }
    }

    /**
     * A page for people following the link, or JSON for API clients.
     */
    private function unavailable(Request $request, string $reason)
    {
        [$status, $title, $message] = self::UNAVAILABLE[$reason];

        if ($request->expectsJson()) {
            return response()->json(['error' => $title, 'reason' => $reason], $status);
        }

        return response()
            ->view('links.unavailable', compact('title', 'message'), $status)
            ->header('X-Robots-Tag', 'noindex');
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
