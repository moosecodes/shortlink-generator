<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Laravel\Jetstream\Jetstream;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Only signed-in users with a verified email address can create links.
 */
class SignedInLinkCreationTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = ['target_url' => 'https://example.com'];

    public function test_guest_cannot_create_a_link(): void
    {
        $this->postJson('/api/manage/new', self::LINK)->assertUnauthorized();

        $this->assertDatabaseCount('shortlinks', 0);
    }

    public function test_the_old_guest_route_is_gone(): void
    {
        $status = $this->postJson('/api/shortlinks/free', self::LINK)->status();

        $this->assertContains($status, [404, 405]);
        $this->assertDatabaseCount('shortlinks', 0);
    }

    public function test_unverified_user_cannot_create_a_link(): void
    {
        Sanctum::actingAs(User::factory()->unverified()->create());

        $this->postJson('/api/manage/new', self::LINK)->assertForbidden();

        $this->assertDatabaseCount('shortlinks', 0);
    }

    public function test_unverified_user_is_sent_to_verify_their_email(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/link/new')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verified_user_can_create_a_link(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $id = $this->postJson('/api/manage/new', self::LINK)->assertCreated()->json('id');

        $this->assertDatabaseHas('shortlinks', ['id' => $id, 'user_id' => $user->id, 'expires_at' => null]);
    }

    public function test_registering_sends_a_verification_email(): void
    {
        if (! Features::enabled(Features::registration())) {
            $this->markTestSkipped('Registration is not enabled.');
        }

        Notification::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
        ]);

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
