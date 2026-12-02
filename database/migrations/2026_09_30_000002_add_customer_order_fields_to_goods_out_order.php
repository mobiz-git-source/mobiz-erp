<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer's own order reference on the Sales Order:
 *   customer_order_no   – PO / LPO number (Nesto, Lulu …) or any order ref
 *   customer_order_date – date on the customer's order
 *   scheduled_date      – requested delivery date (only added if the table
 *                         has no scheduled/delivery date column already)
 */
return new class extends Migration
{
    /** Existing column names that already mean "scheduled / delivery date". */
    public const SCHEDULED_CANDIDATES = ['scheduled_date', 'schedule_date', 'scheduled_at', 'delivery_date'];

    public function up(): void
    {
        Schema::table('goods_out_order', function (Blueprint $table) {
            if (!Schema::hasColumn('goods_out_order', 'customer_order_no')) {
                $table->string('customer_order_no', 50)->nullable()->index();
            }
            if (!Schema::hasColumn('goods_out_order', 'customer_order_date')) {
                $table->date('customer_order_date')->nullable();
            }
            $hasScheduled = false;
            foreach (self::SCHEDULED_CANDIDATES as $col) {
                if (Schema::hasColumn('goods_out_order', $col)) {
                    $hasScheduled = true;
                    break;
                }
            }
            if (!$hasScheduled) {
                $table->date('scheduled_date')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('goods_out_order', function (Blueprint $table) {
            if (Schema::hasColumn('goods_out_order', 'customer_order_no')) {
                $table->dropIndex(['customer_order_no']);
                $table->dropColumn('customer_order_no');
            }
            if (Schema::hasColumn('goods_out_order', 'customer_order_date')) {
                $table->dropColumn('customer_order_date');
            }
            // scheduled_date is left in place: it may have existed before this migration
        });
    }
};
