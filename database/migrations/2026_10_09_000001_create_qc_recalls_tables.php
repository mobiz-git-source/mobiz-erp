<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product recall (mock and actual) — form OS/FSMS/F25.
 *
 * qc_recalls       one recall: the F25 header fields, timings, and a frozen
 *                  snapshot of the trace (affected lots + raw materials)
 *                  taken when the recall was started.
 * qc_recall_lines  everywhere the affected lots went: one row per customer
 *                  invoice line (or other outward movement), with what was
 *                  confirmed / recovered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qc_recalls', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('store_id')->index();
            $t->string('recall_no', 30);
            $t->string('recall_type', 10)->default('Mock');      // Mock | Actual
            $t->string('status', 12)->default('Open');           // Open | Submitted

            // subject batch the recall was started from
            $t->unsignedBigInteger('product_id');
            $t->string('batch', 100);

            // F25 header
            $t->date('recall_date');
            $t->string('coordinator')->nullable();
            $t->text('reason')->nullable();
            $t->text('finished_product_affected')->nullable();
            $t->string('people_affected')->nullable();
            $t->text('symptoms')->nullable();
            $t->string('govt_informed')->nullable();
            $t->string('media_required')->nullable();
            $t->text('contaminant_source')->nullable();

            // F25 forward section (prefilled, editable)
            $t->text('ingredients')->nullable();
            $t->text('packing_details')->nullable();

            // F25 summary block
            $t->text('raw_disposed')->nullable();                 // box (D)
            $t->dateTime('started_at');
            $t->dateTime('ended_at')->nullable();
            $t->text('summary')->nullable();
            $t->string('fully_traced', 5)->nullable();            // Yes | No
            $t->text('evidence')->nullable();
            $t->string('prepared_by')->nullable();
            $t->string('verified_by')->nullable();

            // frozen trace + cached metrics for the register
            $t->longText('snapshot')->nullable();
            $t->decimal('recovery_pct', 6, 2)->nullable();
            $t->unsignedInteger('lines_count')->default(0);
            $t->unsignedInteger('lots_count')->default(0);

            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->softDeletes();

            $t->unique(['store_id', 'recall_no']);
            $t->index(['store_id', 'status']);
            $t->index(['store_id', 'product_id', 'batch']);
        });

        Schema::create('qc_recall_lines', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('recall_id')->index();
            $t->string('line_key', 191);                          // stable key used by "Refresh trace"
            $t->string('line_type', 12)->default('sale');         // sale | movement
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->string('customer_name')->nullable();
            $t->unsignedBigInteger('goods_out_id')->nullable();
            $t->string('reference', 100)->nullable();             // invoice no / movement ref
            $t->string('movement_type', 100)->nullable();
            $t->date('delivery_date')->nullable();
            $t->unsignedBigInteger('product_id');
            $t->string('product_name')->nullable();
            $t->string('batch', 100)->nullable();
            $t->decimal('qty_distributed', 16, 3)->default(0);    // base unit
            $t->string('unit', 50)->nullable();
            $t->decimal('qty_recovered', 16, 3)->default(0);
            $t->string('contact_status', 20)->default('Pending'); // Pending | Contacted | Recovered | Not reachable
            $t->dateTime('contacted_at')->nullable();
            $t->string('remarks', 500)->nullable();
            $t->boolean('stale')->default(false);                 // no longer in the trace after a refresh
            $t->timestamps();

            $t->unique(['recall_id', 'line_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qc_recall_lines');
        Schema::dropIfExists('qc_recalls');
    }
};
