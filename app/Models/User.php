<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'date_of_birth' => 'date',
            'two_factor_confirmed_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'password' => 'hashed',
            'owner_capabilities' => 'array',
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return !empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    protected $appends = [
        'role_badge',
        'scope_badge',
        'status_badge',
        'avatar_url',
    ];

    /**
     * Get avatar image URL or null
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if (!empty($this->avatar)) {
            if (str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')) {
                return $this->avatar;
            }
            return asset('storage/' . $this->avatar);
        }
        return null;
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function reseller()
    {
        return $this->belongsTo(TenantReseller::class, 'reseller_id');
    }

    public function assignedCustomers()
    {
        return $this->hasMany(TenantCustomer::class, 'assigned_collector_id');
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner' || $this->role === 'super_admin';
    }

    public function isIspAdmin(): bool
    {
        return $this->role === 'isp_admin';
    }

    public function isSuperAdmin(): bool
    {
        return $this->isOwner()
            || $this->isIspAdmin()
            || in_array($this->role, ['owner', 'super_admin', 'isp_admin'], true);
    }

    public function canDeleteTickets(): bool
    {
        if (!$this->hasPermission('support.tickets')) {
            return false;
        }
        return $this->isSuperAdmin();
    }

    public function isResellerUser(): bool
    {
        return !empty($this->reseller_id) || str_starts_with($this->role ?? '', 'reseller_');
    }

    public function isResellerAdmin(): bool
    {
        if ($this->isOwner() || $this->isIspAdmin()) {
            return true;
        }
        return in_array($this->role, ['reseller_admin', 'reseller_owner', 'reseller_manager'], true);
    }

    public function isResellerCollector(): bool
    {
        return $this->role === 'reseller_collector'
            || (!empty($this->reseller_id) && in_array($this->role, ['collector', 'isp_collector'], true));
    }

    public function isCollector(): bool
    {
        return in_array($this->role, ['isp_collector', 'collector', 'reseller_collector'], true);
    }

    public function isResellerTech(): bool
    {
        return in_array($this->role, ['reseller_technician', 'technician', 'isp_technician', 'isp_noc', 'isp_lineman'], true);
    }

    public function isTechnician(): bool
    {
        return in_array($this->role, ['isp_technician', 'technician', 'reseller_technician', 'isp_noc', 'isp_lineman'], true);
    }

    /**
     * Tenant Role relationship (dynamic RBAC)
     */
    public function tenantRole()
    {
        return $this->hasOne(TenantRole::class, 'name', 'role')
            ->where('tenant_id', $this->tenant_id);
    }

    /**
     * Check if user has a specific permission strictly from their active TenantRole.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->isOwner() || $this->role === 'isp_admin') {
            return true;
        }

        if (empty($this->role) || empty($this->tenant_id)) {
            return false;
        }

        $permissions = TenantRole::getActivePermissionsFor((int) $this->tenant_id, (string) $this->role);

        return in_array($permission, $permissions, true);
    }

    /**
     * Check if user has any of given roles
     */
    public function hasRole(string ...$roles): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        return in_array($this->role, $roles, true);
    }

    /**
     * Role Visual Badge
     */
    public function getRoleBadgeAttribute(): array
    {
        // Check dynamic custom TenantRole first if tenant_id is set
        if ($this->tenant_id && $this->role) {
            static $roleBadgeCache = [];
            $cacheKey = "{$this->tenant_id}_{$this->role}";
            if (!isset($roleBadgeCache[$cacheKey])) {
                $customRole = TenantRole::where('tenant_id', $this->tenant_id)
                    ->where('name', $this->role)
                    ->first();
                $roleBadgeCache[$cacheKey] = $customRole ? $customRole->badge : null;
            }
            if ($roleBadgeCache[$cacheKey]) {
                $badge = $roleBadgeCache[$cacheKey];
                $badge['label'] = __($badge['label']);
                return $badge;
            }
        }

        return match ($this->role) {
            'owner', 'super_admin' => [
                'label' => __('Platform Owner'),
                'class' => 'bg-purple-50 text-purple-700 border-purple-200',
                'icon' => 'fa-crown',
            ],
            'isp_admin' => [
                'label' => __('Super Admin'),
                'class' => 'bg-purple-50 text-purple-700 border-purple-200',
                'icon' => 'fa-shield-halved',
            ],
            'isp_manager' => [
                'label' => __('Operations Manager'),
                'class' => 'bg-blue-50 text-blue-700 border-blue-200',
                'icon' => 'fa-user-tie',
            ],
            'isp_noc' => [
                'label' => __('NOC Engineer'),
                'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'icon' => 'fa-network-wired',
            ],
            'isp_technician', 'technician' => [
                'label' => __('Field Technician'),
                'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'icon' => 'fa-screwdriver-wrench',
            ],
            'isp_collector', 'collector' => [
                'label' => __('Bill Collector'),
                'class' => 'bg-amber-50 text-amber-700 border-amber-200',
                'icon' => 'fa-money-bill-wave',
            ],
            'isp_support' => [
                'label' => __('Customer Support'),
                'class' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                'icon' => 'fa-headset',
            ],
            'isp_lineman' => [
                'label' => __('Fiber Technician'),
                'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'icon' => 'fa-wrench',
            ],
            'reseller_admin' => [
                'label' => __('Reseller Admin'),
                'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'icon' => 'fa-crown',
            ],
            'reseller_manager' => [
                'label' => __('Reseller Manager'),
                'class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'icon' => 'fa-user-gear',
            ],
            'reseller_technician' => [
                'label' => __('Reseller Technician'),
                'class' => 'bg-teal-50 text-teal-700 border-teal-200',
                'icon' => 'fa-wrench',
            ],
            'reseller_collector' => [
                'label' => __('Reseller Collector'),
                'class' => 'bg-orange-50 text-orange-700 border-orange-200',
                'icon' => 'fa-hand-holding-dollar',
            ],
            default => [
                'label' => $this->role ? __(ucfirst(str_replace('_', ' ', $this->role))) : __('Staff Member'),
                'class' => 'bg-slate-100 text-slate-700 border-slate-200',
                'icon' => 'fa-user',
            ],
        };
    }

    /**
     * Scope Affiliation Badge (ISP Core HQ vs Reseller Sub-ISP Partner)
     */
    public function getScopeBadgeAttribute(): array
    {
        if ($this->reseller_id && $this->reseller) {
            return [
                'scope' => 'RESELLER',
                'label' => $this->reseller->name,
                'sub_label' => __('Partner (:code)', ['code' => $this->reseller->code]),
                'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'icon' => 'fa-handshake',
            ];
        }

        return [
            'scope' => 'ISP_CORE',
            'label' => __('ISP Headquarters'),
            'sub_label' => __('Core Direct Operations'),
            'class' => 'bg-purple-50 text-purple-700 border-purple-200',
            'icon' => 'fa-building',
        ];
    }

    /**
     * Status Visual Badge
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'active' => [
                'label' => __('Active'),
                'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'icon' => 'fa-circle-check',
            ],
            'suspended' => [
                'label' => __('Suspended'),
                'class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'icon' => 'fa-circle-xmark',
            ],
            default => [
                'label' => __('Inactive'),
                'class' => 'bg-slate-100 text-slate-600 border-slate-200',
                'icon' => 'fa-circle-pause',
            ],
        };
    }

    /**
     * Auto Generate Next Staff ID
     */
    public static function generateNextStaffId(int $tenantId): string
    {
        $count = self::where('tenant_id', $tenantId)->count();
        return 'STF-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Staff Attendances relation
     */
    public function attendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TenantStaffAttendance::class, 'user_id');
    }
}
