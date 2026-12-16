<?php

namespace Tests\Feature;

use App\Models\Shortlink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HighPriorityFixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeLink(string $targetUrl, array $params = []): Shortlink
    {
        $user = User::factory()->create();
        $link = Shortlink::create([
            'user_id' => $user->id,
            'short_code' => 'go',
            'target_url' => $targetUrl,
            'short_url' => 'http://localhost/go',
            'hash' => Str::random(16),
            'is_active' => true,
        ]);

        foreach ($params as $key => $value) {
            $link->metadatas()->create(['user_id' => $user->id, 'meta_key' => $key, 'meta_value' => $value]);
        }

        return $link;
    }

    // --- Redirect URLs ---

    public static function redirectCases(): array
    {
        return [
            'no parameters keeps the URL unchanged' => [
                'https://example.com/page', [], 'https://example.com/page',
            ],
            'parameters are added as a query string' => [
                'https://example.com/page', ['utm_source' => 'newsletter'], 'https://example.com/page?utm_source=newsletter',
            ],
            'existing query string is kept' => [
                'https://example.com/page?ref=home', ['utm_source' => 'x'], 'https://example.com/page?ref=home&utm_source=x',
            ],
            'link parameters override the same name' => [
                'https://example.com/?utm_source=old', ['utm_source' => 'new'], 'https://example.com/?utm_source=new',
            ],
            'fragment stays at the end' => [
                'https://example.com/docs#install', ['utm_medium' => 'email'], 'https://example.com/docs?utm_medium=email#install',
            ],
            'values are encoded' => [
                'https://example.com/', ['utm_campaign' => 'spring sale & more'], 'https://example.com/?utm_campaign=spring%20sale%20%26%20more',
            ],
        ];
    }

    #[DataProvider('redirectCases')]
    public function test_redirect_merges_parameters_into_the_target_url(string $target, array $params, string $expected): void
    {
        $this->makeLink($target, $params);

        $this->get('/go')->assertRedirect($expected);
    }

    public function test_final_url_is_the_real_destination_after_create_and_update(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $id = $this->postJson('/api/manage/new', [
            'target_url' => 'https://example.com/page?ref=home',
            'custom_short_code' => 'spring',
            'metadatas' => [['meta_key' => 'utm_source', 'meta_value' => 'newsletter']],
        ])->assertCreated()->json('id');

        $this->assertSame('https://example.com/page?ref=home&utm_source=newsletter', Shortlink::find($id)->final_url);

        $this->patchJson('/api/link/edit/byShortCode', [
            'id' => $id,
            'short_code' => 'spring',
            'target_url' => 'https://example.com/summer',
            'metadatas' => [],
        ])->assertOk();

        $this->assertSame('https://example.com/summer', Shortlink::find($id)->final_url);
    }

    // --- New links: active, premium only with a subscription, expiry ---

    public function test_account_links_start_active_and_do_not_expire(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $link = Shortlink::find(
            $this->postJson('/api/manage/new', ['target_url' => 'https://example.com'])->assertCreated()->json('id')
        );

        $this->assertTrue((bool) $link->is_active);
        $this->assertNull($link->expires_at);
        $this->get('/' . $link->short_code)->assertRedirect('https://example.com');
    }

    public function test_links_stop_redirecting_once_expired(): void
    {
        // Only guest links (no longer created) had an expiry; existing ones still honour it.
        $link = Shortlink::create([
            'user_id' => null,
            'short_code' => 'expiring',
            'target_url' => 'https://example.com',
            'short_url' => 'http://localhost/expiring',
            'hash' => Str::random(16),
            'is_active' => true,
            'expires_at' => now()->addDays(30),
        ]);

        $this->get('/' . $link->short_code)->assertRedirect();

        $this->travel(31)->days();
        $this->get('/' . $link->short_code)->assertStatus(410);
    }

    public function test_links_are_premium_only_for_subscribed_users(): void
    {
        $free = User::factory()->create();
        $subscriber = User::factory()->create();
        DB::table('subscriptions')->insert([
            'user_id' => $subscriber->id,
            'type' => 'default',
            'stripe_id' => 'sub_test',
            'stripe_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($free);
        $freeLink = $this->postJson('/api/manage/new', ['target_url' => 'https://example.com'])->json('id');

        Sanctum::actingAs($subscriber);
        $paidLink = $this->postJson('/api/manage/new', ['target_url' => 'https://example.com'])->json('id');

        $this->assertFalse((bool) Shortlink::find($freeLink)->is_premium);
        $this->assertTrue((bool) Shortlink::find($paidLink)->is_premium);
    }

    // --- Legal pages ---

    public function test_privacy_policy_and_terms_have_real_content(): void
    {
        $this->get('/privacy-policy')->assertOk()
            ->assertSee('What we collect')
            ->assertDontSee('Edit this file');

        $this->get('/terms-of-service')->assertOk()
            ->assertSee('Acceptable use')
            ->assertDontSee('Edit this file');
    }
}
