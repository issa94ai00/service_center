<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invoices priced in a managed currency.
 *
 * The books stay in USD: subtotal, total, remaining and every line's
 * unit_price / line_total keep meaning dollars, so payments, returns, stock
 * costs and reports read them unchanged. An invoice priced in SYP additionally
 * keeps the figures as they were agreed (currency_*), and the rate it was
 * converted at. The USD columns are derived from those — line by line, and the
 * total from the foreign total — so paying the exact SYP total settles the
 * invoice to the cent.
 *
 * discount_value is in the invoice's own currency for a FIXED discount.
 * Existing rows are USD, which the defaults say; the currency_* columns stay
 * null on USD documents.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['sales_invoices', 'purchase_invoices'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->char('currency_code', 3)->default('USD')->after('discount_value');
                $t->decimal('exchange_rate', 18, 6)->default(1)->after('currency_code');
                $t->decimal('currency_subtotal', 18, 2)->nullable()->after('exchange_rate');
                $t->decimal('currency_discount_amount', 18, 2)->nullable()->after('currency_subtotal');
                $t->decimal('currency_total', 18, 2)->nullable()->after('currency_discount_amount');
            });
        }

        foreach (['sales_invoice_items', 'purchase_invoice_items'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->decimal('currency_unit_price', 18, 2)->nullable()->after('line_total');
                $t->decimal('currency_discount_amount', 18, 2)->nullable()->after('currency_unit_price');
                $t->decimal('currency_line_total', 18, 2)->nullable()->after('currency_discount_amount');
            });
        }
    }

    public function down(): void
    {
        foreach (['sales_invoice_items', 'purchase_invoice_items'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['currency_unit_price', 'currency_discount_amount', 'currency_line_total']);
            });
        }

        foreach (['sales_invoices', 'purchase_invoices'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['currency_code', 'exchange_rate', 'currency_subtotal', 'currency_discount_amount', 'currency_total']);
            });
        }
    }
};
