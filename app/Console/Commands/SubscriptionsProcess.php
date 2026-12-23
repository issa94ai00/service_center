<?php

namespace App\Console\Commands;

use App\Models\Central\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class SubscriptionsProcess extends Command
{
    protected $signature = 'subscriptions:process';

    protected $description = 'Persist subscription transitions: lapsed trials and periods enter grace, exhausted grace suspends';

    public function handle(SubscriptionService $subscriptions): int
    {
        $now = now();
        $transitions = 0;

        Subscription::query()
            ->whereIn('status', [
                Subscription::STATUS_TRIALING,
                Subscription::STATUS_ACTIVE,
                Subscription::STATUS_GRACE_PERIOD,
            ])
            ->orderBy('id')
            ->chunkById(200, function ($subscriptionsChunk) use ($subscriptions, $now, &$transitions): void {
                foreach ($subscriptionsChunk as $subscription) {
                    $before = $subscription->status;
                    $after = $subscriptions->applyEffectiveStatus($subscription, $now)->status;

                    if ($after !== $before) {
                        $transitions++;
                        $this->line("Subscription #{$subscription->id} (Tenant #{$subscription->tenant_id}): {$before} -> {$after}");
                    }
                }
            });

        $this->info("Subscription processing completed: {$transitions} transition(s).");

        return Command::SUCCESS;
    }
}
