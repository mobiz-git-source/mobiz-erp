<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('party_offsets', function (Blueprint $table) {
            $table->id();

            // Proves the supplier/customer pairing is a verified link, not
            // just two ids the user happened to pick.
            $table->unsignedBigInteger('supplier_customer_id');

            $table->string('voucher_no', 50)->unique();
            $table->date('in_date');
            $table->decimal('amount', 15, 3); // total offset amount -- must equal both sides' selected-invoice sums
            $table->decimal('vat', 15, 3)->default(0);

            // The two real documents this offset drives -- NOT duplicate
            // ledgers, just the actual SupplierDebitNote / CreditNote rows,
            // so all existing tooling (buildCreditFundingRows() diagnostics,
            // CreditNote/DebitNote reports, etc.) sees perfectly ordinary
            // documents and needs no changes.
            $table->unsignedBigInteger('supplier_debit_note_id')->nullable();
            $table->unsignedBigInteger('credit_note_id')->nullable();

            // Ties both sides' GL lines together as one visibly-atomic
            // journal entry rather than two separate group_nos that just
            // happen to be created together.
            $table->unsignedBigInteger('group_no')->nullable();

            $table->string('narration')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('user_id');

            // 1 = Draft, 2 = Confirmed, 0 = Reversed -- same convention as
            // SupplierDebitNote/CreditNote's own status column.
            $table->tinyInteger('status')->default(1);
            $table->string('reversal_invoice_no', 50)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('supplier_customer_id')->references('id')->on('supplier_customers');
        });
    }

    public function down()
    {
        Schema::dropIfExists('party_offsets');
    }
};
