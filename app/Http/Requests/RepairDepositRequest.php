<?php

namespace App\Http\Requests;

use App\Support\CurrencyRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Money taken against a repair: the deposit at the counter, or the balance
 * paid when the customer comes back for the device.
 */
class RepairDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->hasPermission('repairs.settle') ?? false;
    }

    public function rules(): array
    {
        return [
            // بعملة غير الدولار يُرسَل المبلغ كما سُلِّم (currency_amount)
            // ويحسب الخادم ما يعادله بالدولار.
            'amount' => ['required_without:currency_amount', 'nullable', 'numeric', 'gt:0', 'max:99999999999'],
            ...CurrencyRules::tendered(),
            'payment_method' => ['sometimes', 'in:CASH,BANK,OTHER'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return CurrencyRules::messages() + [
            'amount.required_without' => 'أدخل المبلغ المقبوض.',
            'amount.gt' => 'المبلغ يجب أن يكون أكبر من صفر.',
        ];
    }
}
