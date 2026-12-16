<?php

namespace Tests\Feature;

use App\Models\Shortlink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseTimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_session_uses_utc(): void
    {
        if (DB::getDriverName() !== 'mysql' && DB::getDriverName() !== 'mariadb') {
            $this->markTestSkipped('Only MySQL/MariaDB convert TIMESTAMP columns by session time zone.');
        }

        $this->assertSame('+00:00', DB::selectOne('SELECT @@session.time_zone AS tz')->tz);
    }

    public function test_timestamps_in_a_daylight_saving_gap_are_stored_unchanged(): void
    {
        // 02:30 on the US spring-forward date does not exist in US time zones.
        $clickedAt = Carbon::parse('2026-03-08 02:30:00', 'UTC');

        $link = Shortlink::create([
            'user_id' => User::factory()->create()->id,
            'short_code' => 'dstgap',
            'target_url' => 'https://example.com',
            'short_url' => 'http://localhost/dstgap',
            'hash' => Str::random(16),
        ]);

        $click = $link->clicksOverTime()->create([
            'ip_address' => '203.0.113.1',
            'clicked_at' => $clickedAt,
        ]);

        $this->assertSame('2026-03-08 02:30:00', $click->fresh()->clicked_at->format('Y-m-d H:i:s'));
    }
}
