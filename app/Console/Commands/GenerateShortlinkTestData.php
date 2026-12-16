<?php

namespace App\Console\Commands;

use App\Models\Shortlink;
use App\Models\User;
use Faker\Factory as Faker;
use Faker\Generator;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stevebauman\Location\Facades\Location as LocationService;

class GenerateShortlinkTestData extends Command
{
    protected $signature = 'app:generate-shortlink-test-data
                            {--user= : Only generate links for the user with this email}
                            {--links=3 : Number of links to create per user}
                            {--days=365 : Number of days of click history}';

    protected $description = 'Generate demo shortlinks with a click history, unique visitors and real GeoIP locations';

    private const CHUNK_SIZE = 1000;

    /** Realistic link titles and destinations, so demo screenshots read naturally. */
    private const CAMPAIGNS = [
        ['title' => 'Spring Newsletter', 'url' => 'https://example.com/blog/spring-update'],
        ['title' => 'Product Launch', 'url' => 'https://example.com/launch'],
        ['title' => 'Conference Talk Slides', 'url' => 'https://example.com/talks/scaling-laravel'],
        ['title' => 'Holiday Sale', 'url' => 'https://example.com/shop/holiday-sale'],
        ['title' => 'Podcast Episode 42', 'url' => 'https://example.com/podcast/episode-42'],
        ['title' => 'Developer Docs', 'url' => 'https://example.com/docs/getting-started'],
        ['title' => 'Webinar Signup', 'url' => 'https://example.com/events/webinar'],
        ['title' => 'Instagram Bio', 'url' => 'https://example.com/links'],
    ];

    private Generator $faker;

    public function handle(): int
    {
        $this->faker = Faker::create();

        $users = $this->option('user')
            ? User::where('email', $this->option('user'))->get()
            : User::all();

        if ($users->isEmpty()) {
            $this->error('No matching users found. Register an account or run `artisan db:seed` first.');

            return self::FAILURE;
        }

        $linksPerUser = max(1, (int) $this->option('links'));
        $days = max(1, (int) $this->option('days'));

        foreach ($users as $user) {
            for ($i = 0; $i < $linksPerUser; $i++) {
                $shortlink = DB::transaction(fn () => $this->generateLink($user, $days));

                $this->line(sprintf(
                    '  %s: /%s with %d clicks from %d unique visitors',
                    $user->email,
                    $shortlink->short_code,
                    $shortlink->total_clicks,
                    $shortlink->unique_clicks,
                ));
            }
        }

        $this->info('Shortlink test data generated successfully!');

        return self::SUCCESS;
    }

    private function generateLink(User $user, int $days): Shortlink
    {
        $createdAt = now()->subDays($days)->startOfDay();
        $campaign = $this->faker->randomElement(self::CAMPAIGNS);
        $shortCode = $this->uniqueShortCode();

        $shortlink = Shortlink::create([
            'user_id' => $user->id,
            'title' => $campaign['title'],
            'target_url' => $campaign['url'],
            'short_code' => $shortCode,
            'short_url' => config('app.url') . '/' . $shortCode,
            'hash' => $this->uniqueHash(),
            'is_active' => $this->faker->boolean(80),
            'is_premium' => true,
            'expires_at' => $this->faker->boolean(50) ? now()->addDays(rand(30, 365)) : null,
        ]);

        // Backdate the link so its history lines up with the clicks.
        $shortlink->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

        $visitors = $this->generateVisitors($this->faker->numberBetween(150, 600));
        $seen = [];
        $clicks = [];
        $uniqueClicks = [];
        $locations = [];

        for ($day = 0; $day <= $days; $day++) {
            $date = $createdAt->copy()->addDays($day);
            $count = $this->dailyClickCount($day, $days, $date);

            for ($c = 0; $c < $count; $c++) {
                // Returning visitors: earlier visitors are picked more often.
                $visitor = $visitors[(int) floor(count($visitors) * (mt_rand() / mt_getrandmax()) ** 2)];
                $clickedAt = $date->copy()->setTime(rand(0, 23), rand(0, 59), rand(0, 59));
                $referrer = $this->faker->randomElement([
                    null, null, 'https://www.google.com/', 'https://t.co/', 'https://www.instagram.com/',
                    'https://www.linkedin.com/', 'https://news.ycombinator.com/',
                ]);

                $clicks[] = $this->row([
                    'shortlink_id' => $shortlink->id,
                    'ip_address' => $visitor['ip'],
                    'referrer' => $referrer,
                    'clicked_at' => $clickedAt,
                ], $clickedAt);

                if (! isset($seen[$visitor['ip']])) {
                    $seen[$visitor['ip']] = true;

                    $uniqueClicks[] = $this->row([
                        'shortlink_id' => $shortlink->id,
                        'ip_address' => $visitor['ip'],
                        'device' => $this->faker->randomElement(['Mobile', 'Mobile', 'Desktop', 'Tablet']),
                        'browser' => $this->faker->randomElement(['Chrome', 'Chrome', 'Safari', 'Firefox', 'Edge']),
                        'referrer' => $referrer,
                        'user_agent' => $this->faker->userAgent(),
                    ], $clickedAt);

                    $locations[] = $this->row([
                        'shortlink_id' => $shortlink->id,
                        'user_id' => $user->id,
                        'ip_address' => $visitor['ip'],
                    ] + $visitor['location'], $clickedAt);
                }
            }
        }

        foreach (array_chunk($clicks, self::CHUNK_SIZE) as $chunk) {
            DB::table('clicks_over_times')->insert($chunk);
        }
        foreach (array_chunk($uniqueClicks, self::CHUNK_SIZE) as $chunk) {
            DB::table('unique_clicks')->insert($chunk);
        }
        foreach (array_chunk($locations, self::CHUNK_SIZE) as $chunk) {
            DB::table('locations')->insert($chunk);
        }

        $shortlink->forceFill([
            'total_clicks' => count($clicks),
            'unique_clicks' => count($uniqueClicks),
            'qr_scans' => (int) round(count($clicks) * $this->faker->randomFloat(2, 0.02, 0.15)),
        ])->saveQuietly();

        return $shortlink;
    }

    /**
     * A gradual growth trend with weekly seasonality and occasional viral spikes.
     */
    private function dailyClickCount(int $day, int $days, Carbon $date): int
    {
        $trend = 5 + 35 * ($day / $days);
        $weekend = $date->isWeekend() ? 0.7 : 1.0;
        $noise = $this->faker->randomFloat(2, 0.6, 1.4);
        $spike = $this->faker->boolean(3) ? $this->faker->numberBetween(80, 250) : 0;

        return (int) round($trend * $weekend * $noise) + $spike;
    }

    /**
     * Random public IPs, kept only when the local GeoLite2 database can place them,
     * so the map shows real-looking traffic.
     *
     * @return array<int, array{ip: string, location: array<string, mixed>}>
     */
    private function generateVisitors(int $count): array
    {
        $visitors = [];
        $attempts = 0;

        while (count($visitors) < $count && $attempts++ < $count * 20) {
            // 1.0.0.0 - 223.255.255.255 (public unicast range, before multicast)
            $ip = long2ip(mt_rand(16777216, 3758096383));
            $position = LocationService::get($ip);

            if (! $position || $position->latitude === null) {
                continue;
            }

            $visitors[] = [
                'ip' => $ip,
                'location' => [
                    'driver' => $position->driver,
                    'country_name' => $position->countryName,
                    'country_code' => $position->countryCode,
                    'region_code' => $position->regionCode,
                    'region_name' => $position->regionName,
                    'city_name' => $position->cityName,
                    'zip_code' => $position->zipCode,
                    'iso_code' => $position->isoCode,
                    'postal_code' => $position->postalCode,
                    'latitude' => $position->latitude,
                    'longitude' => $position->longitude,
                    'metro_code' => $position->metroCode,
                    'area_code' => $position->areaCode,
                    'timezone' => $position->timezone,
                ],
            ];
        }

        if ($visitors === []) {
            throw new \RuntimeException('Could not geolocate any IPs. Is database/maxmind/GeoLite2-City.mmdb present?');
        }

        return $visitors;
    }

    private function row(array $attributes, Carbon $timestamp): array
    {
        return ['id' => (string) Str::uuid()] + $attributes + [
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];
    }

    private function uniqueShortCode(): string
    {
        do {
            $code = Str::lower(Str::random(7));
        } while (Shortlink::where('short_code', $code)->exists());

        return $code;
    }

    private function uniqueHash(): string
    {
        do {
            $hash = Str::random(16);
        } while (Shortlink::where('hash', $hash)->exists());

        return $hash;
    }
}
