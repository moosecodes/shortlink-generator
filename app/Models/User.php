<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Cashier\Billable;

// Users must verify their email address before they can create or manage links.
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, Billable;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Initials avatar in the brand colors, used until the user uploads a photo.
     */
    protected function defaultProfilePhotoUrl(): string
    {
        $name = trim(collect(explode(' ', $this->name))->map(fn ($segment) => mb_substr($segment, 0, 1))->join(' '));

        return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&color=FFFFFF&background=FE2C55';
    }

    public function shortlinks()
    {
        return $this->hasMany(Shortlink::class);
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->sendMailSafely(fn () => parent::sendEmailVerificationNotification());
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->sendMailSafely(fn () => parent::sendPasswordResetNotification($token));
    }

    /**
     * A mail provider outage must not turn sign-up or a password reset into a 500.
     * The failure is logged and flagged so the page can tell the user to retry.
     */
    private function sendMailSafely(callable $send): void
    {
        try {
            $send();
        } catch (\Throwable $e) {
            report($e);

            if (request()->hasSession()) {
                request()->session()->put('mail_failed', true);
            }
        }
    }
}
