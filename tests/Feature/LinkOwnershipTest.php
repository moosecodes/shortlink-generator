<?php

namespace Tests\Feature;

use App\Models\Shortlink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LinkOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $intruder;
    private Shortlink $link;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->intruder = User::factory()->create();
        $this->link = $this->makeLink($this->owner, 'owned1');
    }

    private function makeLink(User $user, string $shortCode): Shortlink
    {
        return Shortlink::create([
            'user_id' => $user->id,
            'short_code' => $shortCode,
            'target_url' => 'https://example.com/original',
            'short_url' => 'http://localhost/' . $shortCode,
            'hash' => Str::random(8),
            'is_active' => true,
        ]);
    }

    public function test_user_cannot_delete_another_users_link(): void
    {
        Sanctum::actingAs($this->intruder);

        $this->deleteJson("/api/link/delete/{$this->link->short_code}")->assertNotFound();

        $this->assertDatabaseHas('shortlinks', ['id' => $this->link->id]);
    }

    public function test_owner_can_delete_their_link(): void
    {
        Sanctum::actingAs($this->owner);

        $this->deleteJson("/api/link/delete/{$this->link->short_code}")->assertOk();

        $this->assertDatabaseMissing('shortlinks', ['id' => $this->link->id]);
    }

    public function test_user_cannot_update_another_users_link(): void
    {
        Sanctum::actingAs($this->intruder);

        $this->patchJson('/api/link/edit/byShortCode', [
            'id' => $this->link->id,
            'short_code' => 'owned1',
            'target_url' => 'https://evil.example.com',
        ])->assertNotFound();

        $this->assertSame('https://example.com/original', $this->link->fresh()->target_url);
    }

    public function test_owner_can_update_their_link(): void
    {
        Sanctum::actingAs($this->owner);

        $this->patchJson('/api/link/edit/byShortCode', [
            'id' => $this->link->id,
            'short_code' => 'owned1',
            'target_url' => 'https://example.com/updated',
        ])->assertOk();

        $this->assertSame('https://example.com/updated', $this->link->fresh()->target_url);
    }

    public function test_user_cannot_change_status_of_another_users_link(): void
    {
        Sanctum::actingAs($this->intruder);

        $this->patchJson("/api/link/deactivate/{$this->link->id}")->assertNotFound();
        $this->assertTrue((bool) $this->link->fresh()->is_active);

        $this->link->update(['is_active' => false]);

        $this->patchJson("/api/link/activate/{$this->link->id}")->assertNotFound();
        $this->assertFalse((bool) $this->link->fresh()->is_active);
    }

    public function test_owner_can_change_status_of_their_link(): void
    {
        Sanctum::actingAs($this->owner);

        $this->patchJson("/api/link/deactivate/{$this->link->id}")->assertOk();
        $this->assertFalse((bool) $this->link->fresh()->is_active);

        $this->patchJson("/api/link/activate/{$this->link->id}")->assertOk();
        $this->assertTrue((bool) $this->link->fresh()->is_active);
    }

    public function test_user_cannot_view_clicks_of_another_users_link(): void
    {
        Sanctum::actingAs($this->intruder);

        $this->getJson("/api/clicks/overtime/{$this->link->id}")->assertNotFound();
    }

    public function test_owner_can_view_clicks_of_their_link(): void
    {
        $this->link->clicksOverTime()->create(['ip_address' => '1.2.3.4', 'clicked_at' => now()]);

        Sanctum::actingAs($this->owner);

        $this->getJson("/api/clicks/overtime/{$this->link->id}")
            ->assertOk()
            ->assertJsonPath('datasets.0.data', [1]);
    }

    public function test_analytics_page_renders_for_owner_and_404s_for_others(): void
    {
        $this->actingAs($this->owner)
            ->get("/link/analytics/{$this->link->id}")
            ->assertOk();

        $this->actingAs($this->intruder)
            ->get("/link/analytics/{$this->link->id}")
            ->assertNotFound();
    }
}
