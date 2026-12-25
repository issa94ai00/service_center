<?php

namespace App\Support;

/**
 * Validation for money taken at the counter in a managed currency.
 *
 * The same three fields ride along with every collection — a sale paid as it
 * posts, a repair deposit, the balance at hand-over. `$prefix` names them
 * where the request already has its own (`deposit_` on the intake form).
 */
class CurrencyRules
{
    /**
     * @return array<string, array<int, string>>
     */
    public static function tendered(string $prefix = ''): array
    {
        return [
            $prefix.'currency_code' => ['sometimes', 'nullable', 'string', 'size:3', 'exists:currencies,code'],
            $prefix.'currency_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            $prefix.'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $prefix = ''): array
    {
        return [
            $prefix.'currency_code.exists' => 'العملة غير معرّفة في النظام.',
            $prefix.'currency_amount.min' => 'المبلغ لا يمكن أن يكون سالباً.',
        ];
    }
}
