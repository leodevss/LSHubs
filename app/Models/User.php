<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPasswordLink;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'type', 'tenant_id', 'professional_id'])]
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

    /**
     * Null for `type = dev`; the tenant this staff member belongs to for
     * `type = admin`/`type = professional`. Not global-scoped -- the Dev
     * panel needs to list Admins across every tenant.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** Only set for `type = professional` -- which Professional's own schedule this login sees. */
    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }

    public function isDev(): bool
    {
        return $this->type === 'dev';
    }

    public function isAdmin(): bool
    {
        return $this->type === 'admin';
    }

    public function isProfessional(): bool
    {
        return $this->type === 'professional';
    }

    /**
     * Laravel's default notification links to a single fixed "password.reset"
     * route -- this app has one reset page per guard (admin/professional
     * live on the tenant's own host, dev on the fixed dev subdomain), so the
     * URL has to be built per `type` instead.
     */
    public function sendPasswordResetNotification($token): void
    {
        $url = match (true) {
            $this->isAdmin() => $this->tenant->publicUrl('admin.password.reset', ['token' => $token, 'email' => $this->email]),
            $this->isProfessional() => $this->tenant->publicUrl('professional.password.reset', ['token' => $token, 'email' => $this->email]),
            default => route('dev.password.reset', ['token' => $token, 'email' => $this->email]),
        };

        $this->notify(new ResetPasswordLink($url));
    }
}
