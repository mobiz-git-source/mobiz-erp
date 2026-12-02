<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('salesman_opening_cash', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('user_id');
            $table->decimal('opening_cash', 12, 2)->default(0);

            // Consumption tracking
            $table->tinyInteger('is_used')->default(0); // 0 = available, 1 = already applied to a day close
            $table->unsignedBigInteger('day_close_id')->nullable(); // set when consumed
            $table->timestamp('used_at')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('remarks')->nullable();

            $table->timestamps();

            $table->index(['store_id', 'user_id', 'is_used']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('salesman_opening_cash');
    }
};
