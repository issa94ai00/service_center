<?php

return [

    // Trial length for a shop created without a plan. Sign-up trials use tenancy.signup.trial_days.
    'default_trial_days' => (int) env('SUBSCRIPTION_DEFAULT_TRIAL_DAYS', 14),

    // Days a lapsed trial or period keeps full access, with a warning, before suspension.
    'default_grace_days' => (int) env('SUBSCRIPTION_DEFAULT_GRACE_DAYS', 7),

];
