<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Traits\HasRewardStorePartners;
use App\Models\Traits\HasLoyaltyBalance;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Spatie\Permission\Traits\HasRoles;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable(['name', 'email', 'password', 'phone', 'communication_preferences'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, PasskeyUser, MustVerifyEmail, HasMedia
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, HasPushSubscriptions, HasRewardStorePartners, HasLoyaltyBalance, TwoFactorAuthenticatable, PasskeyAuthenticatable, InteractsWithMedia;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'communication_preferences' => 'array',
            'password' => 'hashed',
        ];
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify((new \App\Notifications\CustomerVerifyEmail())->locale(in_array($this->preferred_locale, ['ru', 'nb', 'en', 'uk'], true) ? $this->preferred_locale : 'nb'));
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('customer_avatar')->useDisk('local')->singleFile();
    }

    public function workerProfile(): HasOne { return $this->hasOne(WorkerProfile::class); }
    public function workerAvailability(): HasOne { return $this->hasOne(WorkerAvailability::class); }
    public function workerApplications() { return $this->hasMany(WorkerApplication::class); }
    public function workerDocuments() { return $this->hasMany(WorkerDocument::class); }
    public function workerPayoutProfile(): HasOne { return $this->hasOne(WorkerPayoutProfile::class, 'worker_id'); }
    public function locationPings() { return $this->hasMany(WorkerLocationPing::class); }
    public function customerOrders() { return $this->hasMany(Order::class, 'customer_id'); }
    public function themePreference(): HasOne { return $this->hasOne(UserThemePreference::class); }
    public function assignedSupportTickets() { return $this->hasMany(SupportTicket::class, 'assigned_to_id'); }
    public function isEligibleWorker(): bool
    {
        $profile = $this->workerProfile;
        if (! $profile || $profile->status !== 'approved') {
            return false;
        }
        if (! in_array($this->workerAvailability?->status, ['online', 'available'], true)) {
            return false;
        }
        // OWNER-GATE HARD BLOCK (security hardening 2026-07-07):
        // Dispatch eligibility MUST be explicitly true. null (never set),
        // false, or missing metadata MUST NOT pass. Only an owner-controlled
        // activation flow may set dispatch_eligibility_intended=true.
        // Admin review (WorkerOnboardingService::approve) must NEVER set it.
        if (data_get($profile->metadata, 'dispatch_eligibility_intended') !== true) {
            return false;
        }
        return true;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (config('database.default') === 'sqlite' && ! extension_loaded('pdo_sqlite')) {
            return true;
        }

        if ($panel->getId() !== 'admin') {
            return false;
        }

        return $this->hasAnyRole([
            'owner',
            'super_admin',
            'admin',
            'dispatcher',
            'finance',
            'support',
            'content_manager',
            'workforce_manager',
            'security_manager',
            'security_reviewer',
            'legal_reviewer',
            'tax_reviewer',
            'compliance_reviewer',
            'rewards_approver',
        ]);
    }
}
