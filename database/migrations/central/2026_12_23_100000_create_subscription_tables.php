<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Label the sign-up flow stores on a trial tenant's `plan` column.
     */
    private const TRIAL_PLAN_LABEL = 'تجريبية';

    /**
     * Grace days for existing tenants. Frozen here so migrated rows keep a fixed window.
     */
    private const LEGACY_GRACE_DAYS = 7;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('name_ar');
            $table->decimal('price_monthly', 15, 4)->default(0);
            $table->decimal('price_yearly', 15, 4)->default(0);
            $table->unsignedSmallInteger('trial_days')->default(14);
            $table->unsignedSmallInteger('grace_period_days')->nullable();
            $table->json('limits_json')->nullable();
            $table->json('features_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->string('cycle', 20)->default('monthly');
            $table->string('status', 20)->default('trialing')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('period_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
        });

        $this->backfillExistingTenants();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_plans');
    }

    /**
     * One subscription per existing tenant, derived from the tenant's current status and expiry,
     * so nobody's access changes on migration. Expired shops stay blocked; grace is not granted
     * retroactively.
     */
    private function backfillExistingTenants(): void
    {
        $now = now();

        DB::table('tenants')->orderBy('id')->each(function (object $tenant) use ($now): void {
            $expiresAt = $tenant->expires_at ? Carbon::parse($tenant->expires_at)->endOfDay() : null;
            $isTrial = $tenant->plan === self::TRIAL_PLAN_LABEL;

            [$status, $values] = match (true) {
                $tenant->status === 'archived' => ['cancelled', ['ends_at' => $now]],
                $tenant->status === 'suspended' => ['suspended', ['suspended_at' => $now]],
                $expiresAt !== null && $expiresAt->isPast() => ['suspended', ['suspended_at' => $now]],
                $isTrial && $expiresAt !== null => ['trialing', ['trial_ends_at' => $expiresAt]],
                default => ['active', ['period_ends_at' => $expiresAt]],
            };

            DB::table('subscriptions')->insert([
                'tenant_id' => $tenant->id,
                'cycle' => 'monthly',
                'status' => $status,
                'starts_at' => $tenant->created_at ?? $now,
                'trial_ends_at' => $values['trial_ends_at'] ?? null,
                'period_ends_at' => $values['period_ends_at'] ?? null,
                'grace_ends_at' => null,
                'ends_at' => $values['ends_at'] ?? null,
                'suspended_at' => $values['suspended_at'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }
};
