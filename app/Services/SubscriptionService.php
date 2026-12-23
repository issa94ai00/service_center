<?php

namespace App\Services;

use App\Models\Central\Subscription;
use App\Models\Central\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Date;
use DateTimeInterface;

/**
 * Platform-side subscription lifecycle for shops (central database only).
 *
 * Access is decided from the stored status and the dates together, so a lapse takes effect at the
 * moment it happens. The scheduled `subscriptions:process` run only persists those transitions.
 */
class SubscriptionService
{
    /** Label the sign-up flow stores in the tenant's `plan` column for a trial. */
    public const TRIAL_PLAN_LABEL = 'تجريبية';

    /**
     * Create the tenant's subscription if it has none. Idempotent.
     */
    public function ensureSubscription(Tenant $tenant): Subscription
    {
        $existing = Subscription::query()->where('tenant_id', $tenant->id)->latest('id')->first();

        if ($existing !== null) {
            return $existing;
        }

        $expiresAt = $tenant->expires_at?->copy()->endOfDay();
        $isTrial = $tenant->plan === self::TRIAL_PLAN_LABEL && $expiresAt !== null;

        return Subscription::query()->create([
            'tenant_id' => $tenant->id,
            'cycle' => 'monthly',
            'status' => $isTrial ? Subscription::STATUS_TRIALING : Subscription::STATUS_ACTIVE,
            'starts_at' => now(),
            'trial_ends_at' => $isTrial ? $expiresAt : null,
            'period_ends_at' => $isTrial ? null : $expiresAt,
        ]);
    }

    /**
     * The status the shop is in right now, from the stored status and its dates. Null when the
     * tenant has no subscription row yet (legacy shops fall back to tenant expiry).
     */
    public function currentStatus(Tenant $tenant, ?DateTimeInterface $now = null): ?string
    {
        $subscription = Subscription::query()->where('tenant_id', $tenant->id)->latest('id')->first();

        return $subscription === null ? null : $this->effectiveStatus($subscription, $now);
    }

    /**
     * Status after applying time: a trial or period that has ended becomes grace until its grace
     * window closes, then suspended. Pure: it reads the row and never writes.
     */
    public function effectiveStatus(Subscription $subscription, ?DateTimeInterface $now = null): string
    {
        $now = Date::instance($now ?? now());
        $status = $subscription->status;

        if ($status === Subscription::STATUS_CANCELLED) {
            return Subscription::STATUS_CANCELLED;
        }

        if ($status === Subscription::STATUS_SUSPENDED) {
            return Subscription::STATUS_SUSPENDED;
        }

        if ($status === Subscription::STATUS_GRACE_PERIOD) {
            // A grace row without an end date is invalid: fail closed.
            return $subscription->grace_ends_at?->isAfter($now)
                ? Subscription::STATUS_GRACE_PERIOD
                : Subscription::STATUS_SUSPENDED;
        }

        $end = $status === Subscription::STATUS_TRIALING ? $subscription->trial_ends_at : $subscription->period_ends_at;

        if ($end === null || $end->isAfter($now)) {
            return $status;
        }

        return $end->copy()->addDays($subscription->graceDays())->isAfter($now)
            ? Subscription::STATUS_GRACE_PERIOD
            : Subscription::STATUS_SUSPENDED;
    }

    /**
     * Persist the transition implied by the clock. Returns the subscription with its new status.
     */
    public function applyEffectiveStatus(Subscription $subscription, ?DateTimeInterface $now = null): Subscription
    {
        $now = Date::instance($now ?? now());
        $effective = $this->effectiveStatus($subscription, $now);

        if ($effective === $subscription->status) {
            return $subscription;
        }

        return DB::connection(config('tenancy.central_connection'))->transaction(function () use ($subscription, $effective, $now) {
            if ($effective === Subscription::STATUS_GRACE_PERIOD) {
                $end = $subscription->status === Subscription::STATUS_TRIALING
                    ? $subscription->trial_ends_at
                    : $subscription->period_ends_at;

                $subscription->update([
                    'status' => Subscription::STATUS_GRACE_PERIOD,
                    'grace_ends_at' => $end->copy()->addDays($subscription->graceDays()),
                ]);
            } else {
                $subscription->update([
                    'status' => Subscription::STATUS_SUSPENDED,
                    'suspended_at' => $subscription->suspended_at ?? $now,
                ]);
            }

            Log::info('subscription.transition', [
                'subscription_id' => $subscription->id,
                'tenant_id' => $subscription->tenant_id,
                'to' => $subscription->status,
            ]);

            return $subscription->refresh();
        });
    }

    /**
     * Move the paid or trial end date, as the admin does by editing the shop's expiry. Extending
     * past now reactivates a lapsed or suspended shop. A null date means it never expires.
     */
    public function syncExpiry(Tenant $tenant, ?Carbon $until): Subscription
    {
        $subscription = $this->ensureSubscription($tenant);

        return DB::connection(config('tenancy.central_connection'))->transaction(function () use ($subscription, $until) {
            if ($subscription->status === Subscription::STATUS_TRIALING) {
                $subscription->update(['trial_ends_at' => $until]);

                return $subscription->refresh();
            }

            $reactivate = $until === null || $until->isFuture();

            if (! $reactivate) {
                // Dated in the past: keep the current stored status; the clock decides grace or suspension.
                $subscription->update(['period_ends_at' => $until]);

                return $subscription->refresh();
            }

            $subscription->update([
                'period_ends_at' => $until,
                'status' => Subscription::STATUS_ACTIVE,
                'grace_ends_at' => null,
                'suspended_at' => null,
            ]);

            return $subscription->refresh();
        });
    }

    /**
     * Whole days left in the trial, rounded up. Zero outside a trial.
     */
    public function getRemainingTrialDays(Subscription $subscription, ?DateTimeInterface $now = null): int
    {
        if ($subscription->status !== Subscription::STATUS_TRIALING || $subscription->trial_ends_at === null) {
            return 0;
        }

        $now = Date::instance($now ?? now());

        return (int) max(0, ceil($now->floatDiffInDays($subscription->trial_ends_at, false)));
    }
}
