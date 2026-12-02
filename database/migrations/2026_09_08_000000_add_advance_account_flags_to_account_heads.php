<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marks which single AccountHead row IS the store-wide "Advance from
 * Customer" liability account, and separately which row IS the "Advance
 * to Supplier" account -- identity markers (exactly one per store per
 * type), NOT permission flags like the existing supplier_dn_allowed/
 * supplier_cn_allowed/customer_dn_allowed/customer_cn_allowed (which
 * multiple accounts can legitimately allow at once).
 *
 * is_customer_advance: used by AccountsPaymentsController when
 * account_type='Customer' -- a Customer Refund always routes through
 * this instead of the customer's own receivable_gl_id, keeping refund
 * activity out of normal AR/sales-adjacent reporting.
 *
 * is_supplier_advance: used ONLY for a blind advance payment to a
 * supplier (is_advance=1, not tied to a specific invoice) -- the
 * existing, live, heavily-used allocation path (paying against real
 * purchase invoices) is UNCHANGED and continues to use the supplier's
 * own payable_gl_id directly, exactly as it does today.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('account_heads', function (Blueprint $table) {
            $table->boolean('is_customer_advance')->default(0)->after('customer_cn_allowed');
            $table->boolean('is_supplier_advance')->default(0)->after('is_customer_advance');
        });
    }

    public function down()
    {
        Schema::table('account_heads', function (Blueprint $table) {
            $table->dropColumn(['is_customer_advance', 'is_supplier_advance']);
        });
    }
};
