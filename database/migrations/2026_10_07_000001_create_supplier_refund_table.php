<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supplier Refund (money received BACK from a supplier), entered from the
 * Collections screen -- the mirror of Customer Refund, which is entered from
 * Payments.
 *
 * Deliberately its own table, NOT cheque_collection_group_customer: that
 * table's customer_group_id / payment_type columns are read as customer /
 * customer-group ids by every receipt report, cancel and recalculation path,
 * so a supplier id stored there would be indistinguishable from a customer
 * id. Here the party is always supplier_id, so ids can never overlap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_refund', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 50)->nullable()->index();
            $table->date('in_date');
            $table->time('in_time')->nullable();
            $table->unsignedBigInteger('supplier_id')->index();
            $table->string('collection_type', 20);            // Cash / Transfer / Cheque
            $table->decimal('amount', 15, 3)->default(0);
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->string('bank', 191)->nullable();           // bank name, as on bank_reconciliation
            $table->date('cheque_date')->nullable();
            $table->string('cheque_no', 100)->nullable();
            $table->string('transfer_id', 100)->nullable();
            $table->string('bank_reference', 191)->nullable();
            $table->text('narration')->nullable();
            $table->tinyInteger('status')->default(2);         // 2 = active, 0 = cancelled
            $table->string('reversal_invoice_no', 50)->nullable();
            $table->date('reversed_at')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('store_id')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_refund');
    }
};
