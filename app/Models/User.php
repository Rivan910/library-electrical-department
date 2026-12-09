<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
     * Resolve the stored relative avatar path on the public disk, if any.
     */
    public function getAvatarPathAttribute(): ?string
    {
        $path = null;

        if (Schema::hasColumn('users', 'avatar')) {
            $path = $this->attributes['avatar'] ?? null;
        }

        if (!$path && Storage::disk('local')->exists('settings/user_avatars.json')) {
            $map = json_decode((string) Storage::disk('local')->get('settings/user_avatars.json'), true);
            if (is_array($map)) {
                $path = $map[(string) $this->id] ?? null;
            }
        }

        if (!$path || !Storage::disk('public')->exists($path)) {
            return null;
        }

        return $path;
    }

    /**
     * Get the cache-busted URL for the user's uploaded profile photo.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        $path = $this->avatar_path;
        if (!$path) {
            return null;
        }

        return route('avatar.show', [
            'user' => $this->id,
            'v' => substr(md5($path), 0, 8),
        ]);
    }
}
