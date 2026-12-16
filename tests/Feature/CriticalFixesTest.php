<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shortlink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CriticalFixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeLink(User $user, string $shortCode = 'abc123', array $overrides = []): Shortlink
    {
        return Shortlink::create(array_merge([
            'user_id' => $user->id,
            'short_code' => $shortCode,
            'target_url' => 'https://example.com',
            'short_url' => 'http://localhost/' . $shortCode,
            'hash' => Str::random(16),
            'is_active' => true,
        ], $overrides));
    }

    // --- Editing a link with parameters ---

    public function test_owner_can_update_link_with_metadata(): void
    {
        $user = User::factory()->create();
        $link = $this->makeLink($user);
        $link->metadatas()->create(['user_id' => $user->id, 'meta_key' => 'old', 'meta_value' => '1']);
        Sanctum::actingAs($user);

        $this->patchJson('/api/link/edit/byShortCode', [
            'id' => $link->id,
            'short_code' => 'abc123',
            'target_url' => 'https://example.com',
            'metadatas' => [
                ['meta_key' => 'utm_source', 'meta_value' => 'newsletter'],
                ['meta_key' => 'utm_medium', 'meta_value' => ''], // untouched UTM field
            ],
        ])->assertOk();

        $this->assertSame(
            ['utm_source' => 'newsletter'],
            $link->metadatas()->pluck('meta_value', 'meta_key')->all(),
        );
    }

    public function test_update_with_duplicate_metadata_keys_keeps_existing_metadata(): void
    {
        $user = User::factory()->create();
        $link = $this->makeLink($user);
        $link->metadatas()->create(['user_id' => $user->id, 'meta_key' => 'keep', 'meta_value' => '1']);
        Sanctum::actingAs($user);

        $this->patchJson('/api/link/edit/byShortCode', [
            'id' => $link->id,
            'short_code' => 'abc123',
            'target_url' => 'https://example.com',
            'metadatas' => [
                ['meta_key' => 'dup', 'meta_value' => 'a'],
                ['meta_key' => 'dup', 'meta_value' => 'b'],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('metadatas');

        $this->assertSame(['keep'], $link->metadatas()->pluck('meta_key')->all());
    }

    // --- Guest links from the landing page ---

    public function test_guest_can_create_free_link(): void
    {
        $response = $this->postJson('/api/shortlinks/free', ['target_url' => 'https://example.com'])
            ->assertCreated();

        $link = Shortlink::findOrFail($response->json('id'));
        $this->assertNull($link->user_id);
        $this->assertTrue((bool) $link->is_active);
        $this->assertSame(config('app.url') . '/' . $link->short_code, $response->json('short_url'));
    }

    public function test_guest_cannot_choose_short_code_or_metadata(): void
    {
        $response = $this->postJson('/api/shortlinks/free', [
            'target_url' => 'https://example.com',
            'custom_short_code' => 'guestpick',
            'metadatas' => [['meta_key' => 'a', 'meta_value' => 'b']],
        ])->assertCreated();

        $this->assertNotSame('guestpick', $response->json('short_code'));
        $this->assertDatabaseCount('metadatas', 0);
    }

    public function test_guest_link_redirects(): void
    {
        $code = $this->postJson('/api/shortlinks/free', ['target_url' => 'https://example.com'])
            ->json('short_code');

        $this->get('/' . $code)->assertRedirect();
    }

    // --- Long URLs, referrers and user agents ---

    public function test_redirect_works_with_long_referrer_and_user_agent(): void
    {
        $link = $this->makeLink(User::factory()->create());

        $this->get('/abc123', [
            'referer' => 'https://example.com/?q=' . str_repeat('a', 1000),
            'User-Agent' => str_repeat('b', 1000),
        ])->assertRedirect();

        $this->assertSame(1, $link->fresh()->total_clicks);
        $this->assertSame(1, $link->uniqueClicks()->count());
    }

    public function test_long_target_url_is_accepted_and_overlong_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/manage/new', [
            'target_url' => 'https://example.com/?q=' . str_repeat('a', 1500),
        ])->assertCreated();

        $this->postJson('/api/manage/new', [
            'target_url' => 'https://example.com/?q=' . str_repeat('a', 2100),
        ])->assertUnprocessable()->assertJsonValidationErrors('target_url');
    }

    // --- Production uses the visitor's real IP ---

    public function test_production_records_the_real_visitor_ip(): void
    {
        $link = $this->makeLink(User::factory()->create());
        $this->app['env'] = 'production';

        $this->get('/abc123', ['REMOTE_ADDR' => '203.0.113.7'])->assertRedirect();

        $this->assertSame(['203.0.113.7'], $link->uniqueClicks()->pluck('ip_address')->all());
    }

    // --- Locations belong to the link owner ---

    public function test_location_is_saved_for_link_owner_not_visitor(): void
    {
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $link = $this->makeLink($owner);

        $this->actingAs($visitor)->get('/abc123')->assertRedirect();

        $location = Location::sole();
        $this->assertSame($link->id, $location->shortlink_id);
        $this->assertSame($owner->id, $location->user_id);
    }

    public function test_analytics_page_only_shows_that_links_locations(): void
    {
        $owner = User::factory()->create();
        $first = $this->makeLink($owner, 'first1');
        $this->makeLink($owner, 'second');

        $this->get('/first1')->assertRedirect();
        $this->get('/second')->assertRedirect();

        $this->actingAs($owner)
            ->get("/link/analytics/{$first->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('locations', 1)
                ->where('locations.0.shortlink_id', $first->id));
    }

    // --- Short code validation ---

    public function test_duplicate_custom_short_code_is_a_validation_error(): void
    {
        $user = User::factory()->create();
        $this->makeLink($user, 'taken');
        Sanctum::actingAs($user);

        $this->postJson('/api/manage/new', [
            'target_url' => 'https://example.com',
            'custom_short_code' => 'taken',
        ])->assertUnprocessable()->assertJsonValidationErrors('custom_short_code');
    }

    public function test_reserved_and_invalid_short_codes_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        foreach (['dashboard', 'login', 'api', 'Pricing', 'bad/code', 'has space', 'ab'] as $code) {
            $this->postJson('/api/manage/new', [
                'target_url' => 'https://example.com',
                'custom_short_code' => $code,
            ])->assertUnprocessable()->assertJsonValidationErrors('custom_short_code');
        }

        $this->postJson('/api/manage/new', [
            'target_url' => 'https://example.com',
            'custom_short_code' => 'my-link_2',
        ])->assertCreated();
    }

    public function test_update_rejects_taken_short_code_but_allows_keeping_own(): void
    {
        $user = User::factory()->create();
        $link = $this->makeLink($user, 'mine');
        $this->makeLink($user, 'other');
        Sanctum::actingAs($user);

        $payload = ['id' => $link->id, 'target_url' => 'https://example.com'];

        $this->patchJson('/api/link/edit/byShortCode', $payload + ['short_code' => 'other'])
            ->assertUnprocessable()->assertJsonValidationErrors('short_code');

        $this->patchJson('/api/link/edit/byShortCode', $payload + ['short_code' => 'dashboard'])
            ->assertUnprocessable()->assertJsonValidationErrors('short_code');

        $this->patchJson('/api/link/edit/byShortCode', $payload + ['short_code' => 'mine'])
            ->assertOk();
    }

    // --- Checkout routes ---

    public function test_checkout_return_routes_exist_and_redirect(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('checkout.success'))->assertRedirect(route('dashboard'));
        $this->actingAs($user)->get(route('checkout.cancel'))->assertRedirect(route('pricing'));
    }

    // --- Errors don't leak internals ---

    public function test_server_errors_do_not_expose_exception_messages(): void
    {
        $user = User::factory()->create();
        $this->makeLink($user);
        Sanctum::actingAs($user);

        // Force a failure inside the controller's own error handling.
        Shortlink::deleting(fn () => throw new \RuntimeException('SQLSTATE secret detail'));

        $this->deleteJson('/api/link/delete/abc123')
            ->assertStatus(500)
            ->assertJson(['error' => 'Failed to delete shortlink.'])
            ->assertDontSee('SQLSTATE secret detail');
    }
}
