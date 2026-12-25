<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\LineType;
use App\Enums\PaymentType;
use App\Enums\TransactionType;
use App\Models\Currency;
use App\Models\CurrencyRate;
use App\Models\Customer;
use App\Models\CustomerTransaction;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Material;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Repair;
use App\Models\Role;
use App\Models\SalesInvoice;
use App\Models\Setting;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * الدولار عملة الدفاتر، وبقية العملات تُدار بأسعار صرف: السند بالليرة يحفظ
 * ما سُلِّم وسعره، ويدخل الدفاتر بما يعادله بالدولار.
 */
class CurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([['invoice_prefix', 'SL-'], ['payment_prefix', 'PAY-']] as [$key, $value]) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'numbers', 'type' => 'string']);
        }

        $this->customer = Customer::factory()->create();
    }

    // ------------------------------------------------------------- management

    public function test_usd_is_the_seeded_base_currency(): void
    {
        $this->actingAs($this->userWith([]));

        $this->getJson('/api/currencies/options')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'USD')
            ->assertJsonPath('data.0.is_base', true)
            ->assertJsonPath('data.0.exchange_rate', '1.000000');
    }

    public function test_managing_currencies_needs_its_permission(): void
    {
        $this->actingAs($this->userWith(['settings.manage']));

        $this->getJson('/api/currencies')->assertForbidden();
        $this->postJson('/api/currencies', $this->syp())->assertForbidden();
    }

    public function test_a_currency_is_added_with_its_first_rate_logged(): void
    {
        $this->actingAs($this->userWith(['currencies.manage']));

        $this->postJson('/api/currencies', ['code' => 'syp'] + $this->syp())
            ->assertCreated()
            ->assertJsonPath('data.code', 'SYP')
            ->assertJsonPath('data.exchange_rate', '13000.000000')
            ->assertJsonPath('data.decimals', 0);

        $this->assertSame(1, CurrencyRate::query()->count());
        $this->postJson('/api/currencies', $this->syp())->assertJsonValidationErrors('code');
    }

    public function test_changing_a_rate_is_logged_and_saving_it_unchanged_is_not(): void
    {
        $user = $this->userWith(['currencies.manage']);
        $this->actingAs($user);
        $syp = $this->createSyp();

        $this->putJson("/api/currencies/{$syp->id}", ['exchange_rate' => '13500'])->assertOk();
        $this->putJson("/api/currencies/{$syp->id}", ['exchange_rate' => '13500.000000', 'name' => 'ليرة'])->assertOk();

        $this->assertSame('13500.000000', $syp->fresh()->exchange_rate);
        $this->assertSame('ليرة', $syp->fresh()->name);

        $this->getJson("/api/currencies/{$syp->id}/rates")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.previous_rate', '13000.000000')
            ->assertJsonPath('data.0.exchange_rate', '13500.000000')
            ->assertJsonPath('data.0.changed_by_name', $user->name);
    }

    public function test_the_base_currency_cannot_be_changed_or_deleted(): void
    {
        $this->actingAs($this->userWith(['currencies.manage']));
        $usd = Currency::query()->where('code', 'USD')->sole();

        $this->putJson("/api/currencies/{$usd->id}", ['exchange_rate' => '2'])->assertJsonValidationErrors('code');
        $this->putJson("/api/currencies/{$usd->id}", ['is_active' => false])->assertJsonValidationErrors('code');
        $this->deleteJson("/api/currencies/{$usd->id}")->assertJsonValidationErrors('code');

        $this->assertSame('1.000000', $usd->fresh()->exchange_rate);
        $this->assertTrue($usd->fresh()->is_active);
    }

    public function test_a_currency_in_use_is_deactivated_not_deleted(): void
    {
        $this->actingAs($this->userWith(['currencies.manage', 'expenses.create']));
        $syp = $this->createSyp();
        $unused = Currency::query()->create(['code' => 'EUR', 'name' => 'يورو', 'symbol' => '€', 'exchange_rate' => '0.9']);

        $this->recordExpense(['currency_code' => 'SYP', 'currency_amount' => '130000'])->assertCreated();

        $this->deleteJson("/api/currencies/{$syp->id}")->assertJsonValidationErrors('code');
        $this->deleteJson("/api/currencies/{$unused->id}")->assertOk();
        $this->assertModelMissing($unused);
    }

    public function test_the_options_list_only_active_currencies(): void
    {
        $this->actingAs($this->userWith([]));
        $this->createSyp(['is_active' => false]);

        $this->getJson('/api/currencies/options')->assertJsonCount(1, 'data');
    }

    // --------------------------------------------------------------- payments

    public function test_a_receipt_in_syp_reaches_the_books_in_usd(): void
    {
        $user = $this->userWith(['payments.create', 'payments.confirm']);
        $this->actingAs($user);
        $this->createSyp();
        $invoice = $this->salesInvoice('100.00', $user);

        $id = $this->postJson('/api/payments', [
            'payment_type' => 'CUSTOMER',
            'customer_id' => $this->customer->id,
            'currency_code' => 'SYP',
            'currency_amount' => '1300000',
            'exchange_rate' => '13000',
            'payment_date' => '2026-05-20',
            'allocations' => [['invoice_type' => 'SALES', 'sales_invoice_id' => $invoice->id, 'amount' => '100.00']],
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', '100.00')
            ->assertJsonPath('data.currency_code', 'SYP')
            ->assertJsonPath('data.currency_amount', '1300000.00')
            ->assertJsonPath('data.exchange_rate', '13000.000000')
            ->json('data.id');

        $this->postJson("/api/payments/{$id}/post")->assertOk();

        $this->assertSame('0.00', $invoice->fresh()->remaining);

        $line = CustomerTransaction::query()->where('type', TransactionType::CUSTOMER_PAYMENT)->sole();
        $this->assertSame('100.00', $line->credit);
        $this->assertStringContainsString('1,300,000 ل.س × 13,000', $line->description);
    }

    public function test_the_usd_amount_is_rounded_to_the_cent(): void
    {
        $this->actingAs($this->userWith(['payments.create']));
        $this->createSyp();

        $this->postJson('/api/payments', $this->technicianPayout() + [
            'currency_code' => 'SYP',
            'currency_amount' => '100000',
        ])
            ->assertCreated()
            // 100000 / 13000 = 7.6923…
            ->assertJsonPath('data.amount', '7.69')
            ->assertJsonPath('data.exchange_rate', '13000.000000');
    }

    public function test_a_rate_that_moved_while_the_form_was_open_is_refused(): void
    {
        $this->actingAs($this->userWith(['payments.create']));
        $this->createSyp();

        $this->postJson('/api/payments', $this->technicianPayout() + [
            'currency_code' => 'SYP',
            'currency_amount' => '130000',
            'exchange_rate' => '12500',
        ])->assertConflict()->assertJsonPath('field', 'exchange_rate');

        $this->assertSame(0, Payment::query()->count());
    }

    public function test_a_foreign_amount_is_required_and_an_inactive_currency_refused(): void
    {
        $this->actingAs($this->userWith(['payments.create']));
        $this->createSyp(['is_active' => false]);

        $this->postJson('/api/payments', $this->technicianPayout() + [
            'currency_code' => 'SYP',
            'currency_amount' => '130000',
        ])->assertConflict()->assertJsonPath('field', 'currency_code');

        Currency::query()->where('code', 'SYP')->update(['is_active' => true]);

        $this->postJson('/api/payments', $this->technicianPayout() + [
            'currency_code' => 'SYP',
            'amount' => '10',
        ])->assertConflict()->assertJsonPath('field', 'currency_amount');
    }

    public function test_a_payment_without_a_currency_stays_usd(): void
    {
        $this->actingAs($this->userWith(['payments.create']));

        $this->postJson('/api/payments', $this->technicianPayout() + ['amount' => '25'])
            ->assertCreated()
            ->assertJsonPath('data.amount', '25.00')
            ->assertJsonPath('data.currency_code', 'USD')
            ->assertJsonPath('data.currency_amount', '25.00');

        $this->assertNull(Payment::query()->sole()->currency_amount);
    }

    // --------------------------------------------------------------- expenses

    public function test_an_expense_in_syp_counts_in_usd_and_keeps_its_rate_on_edit(): void
    {
        $this->actingAs($this->userWith(['expenses.create', 'expenses.edit', 'expenses.view']));
        $syp = $this->createSyp();

        $id = $this->recordExpense(['currency_code' => 'SYP', 'currency_amount' => '650000'])
            ->assertCreated()
            ->assertJsonPath('data.amount', '50.00')
            ->json('data.id');

        // The rate moves; correcting last week's expense keeps last week's rate.
        $syp->update(['exchange_rate' => '14000']);

        $this->putJson("/api/expenses/{$id}", [
            'currency_code' => 'SYP',
            'currency_amount' => '663000',
            'exchange_rate' => '13000',
            'notes' => 'تصحيح',
        ])
            ->assertOk()
            ->assertJsonPath('data.amount', '51.00')
            ->assertJsonPath('data.exchange_rate', '13000.000000');

        // Switching it to USD clears the foreign side.
        $this->putJson("/api/expenses/{$id}", ['currency_code' => 'USD', 'amount' => '40'])
            ->assertOk()
            ->assertJsonPath('data.amount', '40.00')
            ->assertJsonPath('data.currency_amount', '40.00');

        $this->assertNull(Expense::query()->find($id)->currency_amount);
    }

    // ---------------------------------------------------------------- printing

    // ------------------------------------------------------ money at the counter

    public function test_a_sale_paid_in_syp_as_it_posts_is_settled_in_usd(): void
    {
        $user = $this->userWith(['sales.post', 'payments.create', 'payments.confirm']);
        $this->actingAs($user);
        $this->createSyp();
        $draft = $this->salesDraft('100.00', $user);

        $this->postJson("/api/sales/{$draft->id}/post", [
            // The USD figure the form showed is ignored: the server converts.
            'collect_amount' => '1.00',
            'currency_code' => 'SYP',
            'currency_amount' => '650000',
            'exchange_rate' => '13000',
        ])->assertOk()->assertJsonPath('data.remaining', '50.00');

        $payment = Payment::query()->sole();
        $this->assertSame('50.00', $payment->amount);
        $this->assertSame('SYP', $payment->currency_code);
        $this->assertSame('650000.00', $payment->currency_amount);
        $this->assertSame('50.00', $payment->allocations()->sole()->amount);
    }

    public function test_a_sale_paid_in_syp_beyond_what_it_owes_posts_nothing(): void
    {
        $user = $this->userWith(['sales.post', 'payments.create', 'payments.confirm']);
        $this->actingAs($user);
        $this->createSyp();
        $draft = $this->salesDraft('100.00', $user);

        $this->postJson("/api/sales/{$draft->id}/post", [
            'currency_code' => 'SYP',
            'currency_amount' => '1313000',
            'exchange_rate' => '13000',
        ])->assertConflict()->assertJsonPath('field', 'collect_amount');

        $this->assertSame(DocumentStatus::DRAFT, $draft->fresh()->status);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_a_stale_rate_at_the_till_refuses_the_whole_post(): void
    {
        $user = $this->userWith(['sales.post', 'payments.create', 'payments.confirm']);
        $this->actingAs($user);
        $this->createSyp();
        $draft = $this->salesDraft('100.00', $user);

        $this->postJson("/api/sales/{$draft->id}/post", [
            'currency_code' => 'SYP',
            'currency_amount' => '650000',
            'exchange_rate' => '12500',
        ])->assertConflict()->assertJsonPath('field', 'exchange_rate');

        $this->assertSame(DocumentStatus::DRAFT, $draft->fresh()->status);
    }

    public function test_a_repair_deposit_can_be_handed_over_in_syp(): void
    {
        $this->repairSettings();
        $this->actingAs($this->userWith(['repairs.create', 'repairs.view', 'repairs.settle']));
        $this->createSyp();

        $this->postJson('/api/repairs', $this->intake([
            'deposit_currency_code' => 'SYP',
            'deposit_currency_amount' => '260000',
            'deposit_exchange_rate' => '13000',
        ]))->assertCreated()->assertJsonPath('settlement.paid', '20.00');

        $repair = Repair::query()->sole();

        $this->postJson("/api/repairs/{$repair->id}/deposit", [
            'currency_code' => 'SYP',
            'currency_amount' => '130000',
        ])->assertOk()->assertJsonPath('settlement.paid', '30.00');

        $this->assertEqualsCanonicalizing(
            ['260000.00', '130000.00'],
            Payment::query()->pluck('currency_amount')->all(),
        );
    }

    public function test_the_balance_at_hand_over_can_be_collected_in_syp(): void
    {
        $this->repairSettings();
        $this->actingAs($this->userWith(['repairs.create', 'repairs.view', 'repairs.settle']));
        $this->createSyp();

        $this->postJson('/api/repairs', $this->intake(['deposit_amount' => '20']))->assertCreated();
        $repair = Repair::query()->sole();

        $this->postJson("/api/repairs/{$repair->id}/settle", [
            'total' => '80',
            'currency_code' => 'SYP',
            'currency_amount' => '780000',
            'exchange_rate' => '13000',
        ])
            ->assertOk()
            ->assertJsonPath('settlement.due', '0.00')
            ->assertJsonPath('settlement.invoice.remaining', '0.00');

        $receipt = Payment::query()->where('currency_code', 'SYP')->sole();
        $this->assertSame('60.00', $receipt->amount);
    }

    // ------------------------------------------------------ invoices in SYP

    public function test_a_sale_priced_in_syp_books_its_usd_equivalent(): void
    {
        $user = $this->userWith(['sales.create', 'sales.post', 'payments.create', 'payments.confirm']);
        $this->actingAs($user);
        $this->createSyp();
        $material = Material::factory()->inStock('10.000')->create();

        $id = $this->postJson('/api/sales', [
            'customer_id' => $this->customer->id,
            'invoice_date' => '2026-05-10',
            'currency_code' => 'SYP',
            'exchange_rate' => '13000',
            'items' => [['line_type' => 'MATERIAL', 'material_id' => $material->id, 'quantity' => '3', 'unit_price' => '15000']],
        ])
            ->assertCreated()
            ->assertJsonPath('data.currency_code', 'SYP')
            ->assertJsonPath('data.currency_total', '45000.00')
            ->assertJsonPath('data.items.0.currency_unit_price', '15000.00')
            ->assertJsonPath('data.items.0.unit_price', '1.15')
            // Converted as a whole, not 1.15 × 3.
            ->assertJsonPath('data.items.0.line_total', '3.46')
            ->assertJsonPath('data.total', '3.46')
            ->json('data.id');

        // Handing over exactly the SYP total settles the invoice to the cent.
        $this->postJson("/api/sales/{$id}/post", [
            'currency_code' => 'SYP',
            'currency_amount' => '45000',
            'exchange_rate' => '13000',
        ])->assertOk()->assertJsonPath('data.remaining', '0.00');

        $this->assertSame('3.46', CustomerTransaction::query()->where('type', TransactionType::SALES_INVOICE)->sole()->debit);
    }

    public function test_a_syp_invoice_prints_in_syp(): void
    {
        $user = $this->userWith(['sales.create', 'sales.view']);
        $this->actingAs($user);
        $this->createSyp(['show_on_invoices' => true]);
        $material = Material::factory()->inStock('10.000')->create();

        $id = $this->postJson('/api/sales', [
            'customer_id' => $this->customer->id,
            'currency_code' => 'SYP',
            'items' => [['line_type' => 'MATERIAL', 'material_id' => $material->id, 'quantity' => '1', 'unit_price' => '15000']],
        ])->assertCreated()->json('data.id');

        $this->assertStringStartsWith('%PDF-', $this->get("/api/pdf/sales/{$id}")->assertOk()->getContent());
        $this->assertStringStartsWith('%PDF-', $this->get("/api/pdf/sales/{$id}?paper=80mm")->assertOk()->getContent());
    }

    public function test_a_fixed_discount_on_a_syp_invoice_is_in_syp(): void
    {
        $user = $this->userWith(['sales.create']);
        $this->actingAs($user);
        $this->createSyp();
        $material = Material::factory()->inStock('10.000')->create();

        $this->postJson('/api/sales', [
            'customer_id' => $this->customer->id,
            'currency_code' => 'SYP',
            'discount_type' => 'FIXED',
            'discount_value' => '130000',
            'items' => [['line_type' => 'MATERIAL', 'material_id' => $material->id, 'quantity' => '1', 'unit_price' => '1300000']],
        ])
            ->assertCreated()
            ->assertJsonPath('data.currency_discount_amount', '130000.00')
            ->assertJsonPath('data.currency_total', '1170000.00')
            ->assertJsonPath('data.subtotal', '100.00')
            ->assertJsonPath('data.discount_amount', '10.00')
            ->assertJsonPath('data.total', '90.00');
    }

    public function test_a_syp_invoice_at_a_stale_rate_is_refused(): void
    {
        $this->actingAs($this->userWith(['sales.create']));
        $this->createSyp();
        $material = Material::factory()->inStock('10.000')->create();

        $this->postJson('/api/sales', [
            'customer_id' => $this->customer->id,
            'currency_code' => 'SYP',
            'exchange_rate' => '12000',
            'items' => [['line_type' => 'MATERIAL', 'material_id' => $material->id, 'quantity' => '1', 'unit_price' => '13000']],
        ])->assertConflict()->assertJsonPath('field', 'exchange_rate');

        $this->assertSame(0, SalesInvoice::query()->count());
    }

    public function test_editing_a_syp_draft_keeps_the_rate_it_was_priced_at(): void
    {
        $user = $this->userWith(['sales.create', 'sales.post']);
        $this->actingAs($user);
        $syp = $this->createSyp();
        $material = Material::factory()->inStock('10.000')->create();
        $line = ['line_type' => 'MATERIAL', 'material_id' => $material->id, 'quantity' => '1', 'unit_price' => '1300000'];

        $id = $this->postJson('/api/sales', [
            'customer_id' => $this->customer->id,
            'currency_code' => 'SYP',
            'items' => [$line],
        ])->assertCreated()->json('data.id');

        $syp->update(['exchange_rate' => '14000']);

        // An edit saves the draft afresh under a new id.
        $id = $this->putJson("/api/sales/{$id}", ['items' => [['quantity' => '2'] + $line]])
            ->assertOk()
            ->assertJsonPath('data.exchange_rate', '13000.000000')
            ->assertJsonPath('data.total', '200.00')
            ->json('data.id');

        // Posting does not re-price it either.
        $this->postJson("/api/sales/{$id}/post")->assertOk()->assertJsonPath('data.total', '200.00');
    }

    public function test_a_purchase_priced_in_syp_costs_its_usd_equivalent(): void
    {
        $user = $this->userWith(['purchases.create', 'purchases.post']);
        $this->actingAs($user);
        $this->createSyp();
        $material = Material::factory()->create(['cost_method' => \App\Enums\CostMethod::LAST_PURCHASE]);
        $supplier = \App\Models\Supplier::factory()->create();

        $id = $this->postJson('/api/purchases', [
            'supplier_id' => $supplier->id,
            'currency_code' => 'SYP',
            'items' => [[
                'material_id' => $material->id,
                'unit_id' => $material->unit_id,
                'quantity' => '4',
                'unit_price' => '65000',
            ]],
        ])
            ->assertCreated()
            ->assertJsonPath('data.currency_total', '260000.00')
            ->assertJsonPath('data.total', '20.00')
            ->json('data.id');

        $this->postJson("/api/purchases/{$id}/post")->assertOk();

        $this->assertSame('20.00', \App\Models\SupplierTransaction::query()->sole()->credit);
        $this->assertEquals(5.0, (float) $material->fresh()->cost_price);
    }

    // ------------------------------------------------------------ cash report

    public function test_cash_is_counted_in_the_currency_it_was_handed_over_in(): void
    {
        $user = $this->userWith(['reports.view']);
        $this->actingAs($user);
        $syp = $this->createSyp();

        // Before the period: 1,300,000 SYP came in, 100 USD went out.
        $this->payment($user, 'CUSTOMER', '100.00', '2026-04-30', 'SYP', '1300000');
        $this->payment($user, 'SUPPLIER', '100.00', '2026-04-30');

        // In the period: 650,000 SYP in, 260,000 SYP spent, 40 USD in by bank.
        $this->payment($user, 'CUSTOMER', '50.00', '2026-05-10', 'SYP', '650000');
        $this->payment($user, 'CUSTOMER', '40.00', '2026-05-11', method: 'BANK');
        $this->recordExpenseRow($user, '20.00', '2026-05-12', 'SYP', '260000');

        // A cancelled receipt and one after the period count for nothing.
        $this->payment($user, 'CUSTOMER', '999.00', '2026-05-13', status: DocumentStatus::CANCELLED);
        $this->payment($user, 'CUSTOMER', '999.00', '2026-06-01');

        // Today's rate has moved: only the USD total uses it.
        $syp->update(['exchange_rate' => '14000']);

        $data = $this->getJson('/api/reports/cash-by-currency?from=2026-05-01&to=2026-05-31')
            ->assertOk()
            ->json('data');

        [$usd, $sypRow] = $data['currencies'];

        $this->assertSame('USD', $usd['code']);
        $this->assertSame('-100.00', $usd['opening']);
        $this->assertSame('40.00', $usd['received']);
        $this->assertSame('-60.00', $usd['closing']);

        $this->assertSame('SYP', $sypRow['code']);
        $this->assertSame('1300000.00', $sypRow['opening']);
        $this->assertSame('650000.00', $sypRow['received']);
        $this->assertSame('260000.00', $sypRow['paid']);
        $this->assertSame('1690000.00', $sypRow['closing']);
        $this->assertSame('120.71', $sypRow['closing_usd']);

        $this->assertSame('60.71', $data['total_usd']);
    }

    public function test_the_cash_report_needs_a_period(): void
    {
        $this->actingAs($this->userWith(['reports.view']));

        $this->getJson('/api/reports/cash-by-currency')->assertJsonValidationErrors(['from', 'to']);
    }

    public function test_documents_print_with_foreign_amounts(): void
    {
        $user = $this->userWith(['sales.view', 'payments.create', 'payments.view']);
        $this->actingAs($user);
        $this->createSyp(['show_on_invoices' => true]);
        $invoice = $this->salesInvoice('100.00', $user);

        $payment = Payment::query()->create([
            'payment_type' => PaymentType::CUSTOMER,
            'customer_id' => $this->customer->id,
            'amount' => '50.00',
            'currency_code' => 'SYP',
            'exchange_rate' => '13000',
            'currency_amount' => '650000',
            'payment_method' => 'CASH',
            'payment_date' => '2026-05-05',
            'status' => DocumentStatus::POSTED,
            'recorded_by' => $user->id,
        ]);

        $this->assertStringStartsWith('%PDF-', $this->get("/api/pdf/sales/{$invoice->id}")->assertOk()->getContent());
        $this->assertStringStartsWith('%PDF-', $this->get("/api/pdf/payments/{$payment->id}")->assertOk()->getContent());
        $this->assertStringStartsWith('%PDF-', $this->get("/api/pdf/payments/{$payment->id}?paper=80mm")->assertOk()->getContent());
    }

    public function test_a_statement_prints_its_balance_in_the_shown_currencies(): void
    {
        $user = $this->userWith(['statements.view', 'customers.view']);
        $this->actingAs($user);
        $this->createSyp(['show_on_invoices' => true]);
        $this->salesInvoice('100.00', $user);

        $this->assertStringStartsWith('%PDF-', $this->get("/api/pdf/customers/{$this->customer->id}/statement")->assertOk()->getContent());
    }

    // ---------------------------------------------------------------- helpers

    /** @return array<string, mixed> */
    protected function syp(): array
    {
        return ['code' => 'SYP', 'name' => 'ليرة سورية', 'symbol' => 'ل.س', 'exchange_rate' => '13000', 'decimals' => 0];
    }

    /** @param  array<string, mixed>  $overrides */
    protected function createSyp(array $overrides = []): Currency
    {
        return Currency::query()->create([...$this->syp(), ...$overrides]);
    }

    /** @return array<string, mixed> */
    protected function technicianPayout(): array
    {
        $technician = \App\Models\Technician::query()->create(['name' => 'خبير', 'commission_rate' => 50]);

        return ['payment_type' => 'TECHNICIAN', 'technician_id' => $technician->id, 'payment_date' => '2026-05-20'];
    }

    /** @param  array<string, mixed>  $data */
    protected function recordExpense(array $data): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/expenses', [
            'expense_category_id' => ExpenseCategory::query()->firstOrFail()->id,
            'expense_date' => '2026-05-18',
            ...$data,
        ]);
    }

    protected function salesInvoice(string $total, User $user): SalesInvoice
    {
        return app(InvoiceService::class)->postSales($this->salesDraft($total, $user), $user->id);
    }

    protected function salesDraft(string $total, User $user): SalesInvoice
    {
        $material = Material::factory()->inStock('10.000')->create();

        return app(InvoiceService::class)->saveSalesDraft(new SalesInvoice, [
            'customer_id' => $this->customer->id,
            'invoice_date' => '2026-05-10',
            'items' => [['line_type' => LineType::MATERIAL, 'material_id' => $material->id, 'quantity' => '1', 'unit_price' => $total]],
        ], $user->id);
    }

    protected function payment(
        User $user,
        string $type,
        string $amount,
        string $date,
        string $code = 'USD',
        ?string $foreign = null,
        string $method = 'CASH',
        DocumentStatus $status = DocumentStatus::POSTED,
    ): Payment {
        $party = $type === 'SUPPLIER'
            ? ['supplier_id' => \App\Models\Supplier::factory()->create()->id]
            : ['customer_id' => $this->customer->id];

        return Payment::query()->create([
            'payment_type' => $type,
            ...$party,
            'amount' => $amount,
            'currency_code' => $code,
            'exchange_rate' => $foreign ? bcdiv($foreign, $amount, 6) : '1',
            'currency_amount' => $foreign,
            'payment_method' => $method,
            'payment_date' => $date,
            'status' => $status,
            'recorded_by' => $user->id,
        ]);
    }

    protected function recordExpenseRow(User $user, string $amount, string $date, string $code, string $foreign): Expense
    {
        return Expense::query()->create([
            'expense_category_id' => ExpenseCategory::query()->firstOrFail()->id,
            'amount' => $amount,
            'currency_code' => $code,
            'exchange_rate' => bcdiv($foreign, $amount, 6),
            'currency_amount' => $foreign,
            'payment_method' => 'CASH',
            'expense_date' => $date,
            'status' => Expense::POSTED,
            'recorded_by' => $user->id,
        ]);
    }

    protected function repairSettings(): void
    {
        Setting::query()->updateOrCreate(
            ['key' => 'repair_receipt_prefix'],
            ['value' => 'RPR-', 'group' => 'numbers', 'type' => 'string'],
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function intake(array $overrides = []): array
    {
        return [
            'customer_id' => $this->customer->id,
            'device_type' => 'جوال',
            'reported_issue' => 'شاشة مكسورة',
            'estimated_cost' => '80',
            ...$overrides,
        ];
    }

    /** @param  array<int, string>  $permissions */
    protected function userWith(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create(['name' => 'دور '.$user->id, 'slug' => 'role-'.$user->id]);

        foreach ($permissions as $slug) {
            $role->permissions()->attach(
                Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug, 'group' => explode('.', $slug)[0]])
            );
        }

        $user->roles()->attach($role);

        return $user->fresh();
    }
}
