<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['active' => true];

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /** @return array{total_reports: int, lost_open: int, found_open: int, completed_reports: int, claims_submitted: int, claims_received: int} */
    public function accountStats(): array
    {
        return [
            'total_reports' => $this->reports()->count(),
            'lost_open' => $this->reports()->where('kind', Report::LOST)->whereIn('status', Report::OPEN)->count(),
            'found_open' => $this->reports()->where('kind', Report::FOUND)->whereIn('status', Report::OPEN)->count(),
            'completed_reports' => $this->reports()->where('status', Report::COMPLETED)->count(),
            'claims_submitted' => Claim::where('claimant_id', $this->id)->count(),
            'claims_received' => Claim::whereHas('foundReport', fn ($query) => $query->where('user_id', $this->id))->count(),
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
