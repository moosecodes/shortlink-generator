<?php

namespace Tests\Feature;

use App\Models\Shortlink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GenerateShortlinkTestDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_consistent_demo_data_for_one_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->artisan('app:generate-shortlink-test-data', [
            '--user' => $user->email,
            '--links' => 2,
            '--days' => 30,
        ])->assertSuccessful();

        $links = Shortlink::where('user_id', $user->id)->get();
        $this->assertCount(2, $links);
        $this->assertSame(0, Shortlink::where('user_id', $other->id)->count());

        foreach ($links as $link) {
            $this->assertSame(config('app.url') . '/' . $link->short_code, $link->short_url);

            // Stored counters match the event tables.
            $this->assertSame($link->total_clicks, $link->clicksOverTime()->count());
            $this->assertSame($link->unique_clicks, $link->uniqueClicks()->count());
            $this->assertGreaterThan(0, $link->unique_clicks);
            $this->assertLessThan($link->total_clicks, $link->unique_clicks);

            // One located visitor per unique click, owned by the link's user.
            $this->assertSame($link->unique_clicks, $link->locations()->where('user_id', $user->id)->count());
            $this->assertSame(0, $link->locations()->whereNull('latitude')->count());

            // Clicks are spread over the requested history.
            $days = DB::table('clicks_over_times')
                ->where('shortlink_id', $link->id)
                ->selectRaw('COUNT(DISTINCT DATE(clicked_at)) as days')
                ->value('days');
            $this->assertGreaterThan(20, $days);
        }
    }

    public function test_chart_groups_clicks_by_click_date(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:generate-shortlink-test-data', [
            '--user' => $user->email,
            '--links' => 1,
            '--days' => 14,
        ])->assertSuccessful();

        $link = Shortlink::where('user_id', $user->id)->sole();
        Sanctum::actingAs($user);

        $response = $this->getJson("/api/clicks/overtime/{$link->id}")->assertOk();

        $this->assertGreaterThan(10, count($response->json('labels')));
        $this->assertSame($link->total_clicks, array_sum($response->json('datasets.0.data')));
    }

    public function test_fails_cleanly_for_unknown_user(): void
    {
        $this->artisan('app:generate-shortlink-test-data', ['--user' => 'nobody@example.com'])
            ->assertFailed();
    }
}
