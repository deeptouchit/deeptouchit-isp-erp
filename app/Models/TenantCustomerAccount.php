<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class TenantCustomerAccount extends Authenticatable
{
    use Notifiable;

    protected $table = 'tenant_customer_accounts';
    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token', 'session_version', 'verified_email_fingerprint'];

    public static function emailFingerprint(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), (string) config('app.key'));
    }

    public function hasVerifiedRecoveryEmail(string $email): bool
    {
        return $this->verified_at !== null && is_string($this->verified_email_fingerprint)
            && hash_equals($this->verified_email_fingerprint, self::emailFingerprint($email));
    }

    protected static function booted(): void
    {
        static::updating(function (self $account): void {
            if ($account->isDirty('status') && $account->status !== 'active') {
                $account->session_version = Str::random(64);
                $account->remember_token = null;
            }
        });
    }

    public function sessionFingerprint(): string
    {
        return hash_hmac('sha256', $this->password . '|' . ($this->session_version ?? ''), (string) config('app.key'));
    }

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'force_password_change' => 'boolean',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function customer()
    {
        return $this->belongsTo(TenantCustomer::class, 'customer_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && $this->customer?->tenant_id === $this->tenant_id
            && !in_array($this->customer?->status, ['disabled', 'archived'], true);
    }
}
