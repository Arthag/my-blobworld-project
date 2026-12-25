<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;  // Email verification is out of scope for Milestone 3.
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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

    /** @return HasMany<Blob, $this> */
    public function blobs(): HasMany
    {
        return $this->hasMany(Blob::class);
    }

    /** @return HasMany<BreedingSession, $this> */
    public function breedingSessions(): HasMany
    {
        return $this->hasMany(BreedingSession::class);
    }

    /** @return HasMany<BreedingOffer, $this> */
    public function breedingOffers(): HasMany
    {
        return $this->hasMany(BreedingOffer::class);
    }

    /** @return HasMany<Habitat, $this> */
    public function habitats(): HasMany
    {
        return $this->hasMany(Habitat::class);
    }
}
