<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'code', 'name', 'name_ar', 'price_monthly', 'price_yearly', 'trial_days', 'grace_period_days',
        'limits_json', 'features_json', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:4',
            'price_yearly' => 'decimal:4',
            'trial_days' => 'integer',
            'grace_period_days' => 'integer',
            'limits_json' => 'array',
            'features_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function getConnectionName(): ?string
    {
        return config('tenancy.central_connection');
    }
}
