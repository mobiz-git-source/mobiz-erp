<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('party_offset_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('party_offset_id');
            $table->enum('side', ['AP', 'AR']);
            // AP: supplier_outstanding.id. AR: invoice_outstanding.id.
            $table->unsignedBigInteger('invoice_id');
            $table->decimal('amount', 15, 3);
            $table->unsignedBigInteger('store_id');
            $table->timestamps();

            $table->foreign('party_offset_id')->references('id')->on('party_offsets');
            $table->index(['side', 'invoice_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('party_offset_allocations');
    }
};
