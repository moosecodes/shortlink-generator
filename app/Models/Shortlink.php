<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\UniqueClick;
use Carbon\Carbon;

class Shortlink extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'title',
        'user_id',
        'short_code',
        'hash',
        'target_url',
        'final_url',
        'short_url',
        'is_active',
        'is_premium',
        'total_clicks',
        'unique_clicks',
        'qr_scans',
        'expires_at',
    ];

    // Indicate that the primary key is not an incrementing integer
    public $incrementing = false;

    // Specify the primary key type
    protected $keyType = 'string';

    protected $casts = [
        'expires_at' => 'datetime',
        'clicked_at' => 'datetime',
    ];

    /**
     * Check if the shortlink is expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Scope to filter active and non-expired shortlinks.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Scope to shortlinks owned by the given user.
     */
    public function scopeOwnedBy($query, User $user)
    {
        return $query->where('user_id', $user->id);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function uniqueClicks()
    {
        return $this->hasMany(UniqueClick::class);
    }

    public function metadatas()
    {
        return $this->hasMany(Metadata::class, 'shortlink_id');
    }

    public function locations()
    {
        return $this->hasMany(Location::class);
    }

    public function clicksOverTime()
    {
        return $this->hasMany(ClicksOverTime::class);
    }
}
