<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Jetstream\Jetstream;
use RuntimeException;
use Tests\TestCase;

class MailFailureTest extends TestCase
{
    use RefreshDatabase;

    /** Every notification fails, as when the mail provider rejects the sender. */
    private function breakMail(): void
    {
        $this->mock(Dispatcher::class)
            ->shouldReceive('send')
            ->andThrow(new RuntimeException('The moosecodes.net domain is not verified.'));
    }

    public function test_sign_up_survives_a_mail_failure_and_says_so(): void
    {
        $this->breakMail();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->get('/dashboard')->assertRedirect(route('verification.notice'));

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/VerifyEmail')->where('mailFailed', true));

        // Shown once, not on every visit.
        $this->get(route('verification.notice'))
            ->assertInertia(fn (Assert $page) => $page->where('mailFailed', false));
    }

    public function test_resending_the_verification_email_reports_a_failure(): void
    {
        $this->breakMail();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'));

        $this->get(route('verification.notice'))
            ->assertInertia(fn (Assert $page) => $page->where('mailFailed', true));
    }

    public function test_a_password_reset_request_survives_a_mail_failure(): void
    {
        $this->breakMail();
        $user = User::factory()->create();

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password');

        $this->get('/forgot-password')
            ->assertInertia(fn (Assert $page) => $page->where('mailFailed', true));
    }

    public function test_working_mail_sends_the_email_and_shows_no_error(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('verification.send'));

        Notification::assertSentTo($user, \Illuminate\Auth\Notifications\VerifyEmail::class);
        $this->get(route('verification.notice'))
            ->assertInertia(fn (Assert $page) => $page->where('mailFailed', false));
    }
}
