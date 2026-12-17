<?php

namespace Tests\Feature;

use App\Models\Shortlink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UnavailableLinkTest extends TestCase
{
    use RefreshDatabase;

    private function makeLink(array $attributes = []): Shortlink
    {
        return Shortlink::create(array_merge([
            'user_id' => User::factory()->create()->id,
            'short_code' => 'go',
            'target_url' => 'https://example.com',
            'short_url' => 'http://localhost/go',
            'hash' => Str::random(16),
            'is_active' => true,
        ], $attributes));
    }

    public function test_an_unknown_code_shows_a_not_found_page(): void
    {
        $this->get('/does-not-exist')
            ->assertNotFound()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSee("This link doesn't exist")
            ->assertSee('Go to ' . config('app.name'));
    }

    public function test_an_unknown_code_returns_json_to_api_clients(): void
    {
        $this->getJson('/does-not-exist')
            ->assertNotFound()
            ->assertJson(['reason' => 'missing']);
    }

    public function test_a_paused_link_shows_a_page_and_records_nothing(): void
    {
        $link = $this->makeLink(['is_active' => false]);

        $this->get('/go')->assertNotFound()->assertSee('This link is paused');

        $link->refresh();
        $this->assertSame(0, $link->total_clicks);
        $this->assertSame(0, $link->clicksOverTime()->count());
    }

    public function test_an_expired_link_shows_a_gone_page(): void
    {
        $this->makeLink(['expires_at' => now()->subDay()]);

        $this->get('/go')->assertStatus(410)->assertSee('This link has expired');
        $this->getJson('/go')->assertStatus(410)->assertJson(['reason' => 'expired']);
    }

    public function test_an_active_link_still_redirects(): void
    {
        $this->makeLink();

        $this->get('/go')->assertRedirect('https://example.com');
    }
}
