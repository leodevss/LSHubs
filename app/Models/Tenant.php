<?php

namespace App\Models;

use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name', 'slug', 'subdomain', 'custom_domain', 'custom_domain_verified_at',
    'status', 'plan_tier', 'asaas_api_key', 'asaas_environment', 'asaas_webhook_token',
    'late_fine_percentage', 'late_interest_percentage',
    'whatsapp_sender_number', 'google_maps_url', 'latitude', 'longitude', 'logo_path',
    'document_number', 'state_registration', 'letterhead_address',
    'trial_ends_at', 'subscription_active_until', 'business_type', 'platform_asaas_customer_id',
])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'custom_domain_verified_at' => 'datetime',
            'asaas_api_key' => 'encrypted',
            'asaas_webhook_token' => 'encrypted',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'trial_ends_at' => 'datetime',
            'subscription_active_until' => 'datetime',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function hubModuleSetting(): HasOne
    {
        return $this->hasOne(HubModuleSetting::class);
    }

    public function hubLinks(): HasMany
    {
        return $this->hasMany(HubLink::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(TenantModule::class);
    }

    public function hasModule(string $key): bool
    {
        return $this->modules->contains('module_key', $key);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasAsaasConfigured(): bool
    {
        return filled($this->asaas_api_key);
    }

    /**
     * Gate for the Admin panel (EnsureSubscriptionActive) -- true during the
     * free trial OR while a paid subscription period is still running. The
     * public Hub and client portal never check this: only the lojista's own
     * management screens are affected by a lapsed subscription.
     */
    public function hasActiveAccess(): bool
    {
        $now = now();

        return ($this->trial_ends_at && $now->lt($this->trial_ends_at))
            || ($this->subscription_active_until && $now->lt($this->subscription_active_until));
    }

    public function isOnTrial(): bool
    {
        return $this->trial_ends_at && now()->lt($this->trial_ends_at);
    }

    public function trialDaysRemaining(): int
    {
        return $this->trial_ends_at ? now()->diffInDays($this->trial_ends_at) : 0;
    }

    public function monthlyPrice(): float
    {
        $catalog = config('modules.catalog');

        $modulesTotal = $this->modules->sum(fn (TenantModule $module) => (float) ($catalog[$module->module_key]['price'] ?? 0));

        return (float) config('modules.base_price') + $modulesTotal;
    }

    /**
     * Build an absolute URL to a named portal/admin route on this tenant's
     * own host. Needed because routes/portal.php isn't bound via
     * Route::domain() (tenant hosts are dynamic), so route() has no way to
     * know which host to use outside of an actual request -- this mirrors
     * the inverse of what ResolveTenant does when reading the Host header.
     */
    public function publicUrl(string $routeName, mixed $params = []): string
    {
        $host = $this->custom_domain_verified_at && $this->custom_domain
            ? $this->custom_domain
            : $this->subdomain.'.'.config('ardesk.base_domain');

        return 'https://'.$host.route($routeName, $params, absolute: false);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function mapsEmbedUrl(): ?string
    {
        return $this->hasCoordinates()
            ? "https://www.google.com/maps?q={$this->latitude},{$this->longitude}&z=16&output=embed"
            : null;
    }

    public function mapsUrl(): ?string
    {
        return $this->hasCoordinates()
            ? "https://www.google.com/maps/search/?api=1&query={$this->latitude},{$this->longitude}"
            : null;
    }

    public function wazeUrl(): ?string
    {
        return $this->hasCoordinates()
            ? "https://waze.com/ul?ll={$this->latitude},{$this->longitude}&navigate=yes"
            : null;
    }
}
