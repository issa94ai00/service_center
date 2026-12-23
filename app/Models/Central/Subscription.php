<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A shop's commercial state on the platform: trial, paid period, grace, suspension. Lives in the
 * central database next to the tenant. The tenant's `expires_at` and `status` are kept in sync as
 * mirrors for the admin screens.
 */
class Subscription extends Model
{
    public const STATUS_TRIALING = 'trialing';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_GRACE_PERIOD = 'grace_period';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_CANCELLED = 'cancelled';

    /** States in which the shop keeps full access. Grace is access with a warning. */
    public const ACCESS_STATUSES = [self::STATUS_TRIALING, self::STATUS_ACTIVE, self::STATUS_GRACE_PERIOD];

    protected $fillable = [
        'tenant_id', 'plan_id', 'cycle', 'status', 'starts_at', 'trial_ends_at', 'period_ends_at',
        'grace_ends_at', 'ends_at', 'suspended_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'period_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'ends_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.central_connection');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function hasAccess(): bool
    {
        return in_array($this->status, self::ACCESS_STATUSES, true);
    }

    /**
     * Grace days after a lapse: the plan's own value when set, else the platform default.
     */
    public function graceDays(): int
    {
        return $this->plan?->grace_period_days ?? (int) config('subscription.default_grace_days');
    }
}
