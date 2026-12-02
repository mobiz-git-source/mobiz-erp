<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotency Tokens Table
 * ─────────────────────────────────────────────────────────────────────────
 * ONE table used by ALL forms in the application.
 *
 * How it works:
 *   1. The Blade renders a hidden input: <input name="idempotency_token"
 *      value="{{ Str::uuid() }}"> — a fresh UUID every page load.
 *   2. On POST the controller calls DB::table('idempotency_tokens')
 *      ->insertOrIgnore([...]) with that UUID as the primary key.
 *   3. If the INSERT succeeds (1 row affected)  → first submission, proceed.
 *      If the INSERT returns 0 (key already exists) → duplicate, redirect.
 *   4. After saving the record the controller writes the generated invoice_no
 *      back to result_invoice_no so the duplicate redirect can show it.
 *
 * Reuse across forms:
 *   Pass a different `form_type` string per controller, e.g.
 *     'payment_collection_new'
 *     'sales_order'
 *     'cheque_collection'
 *   The table handles all of them without schema changes.
 *
 * Cleanup:
 *   Run a scheduled job to DELETE rows older than 7–30 days.
 *   Add to App\Console\Kernel:
 *     $schedule->call(fn () =>
 *         DB::table('idempotency_tokens')
 *             ->where('created_at', '<', now()->subDays(7))
 *             ->delete()
 *     )->daily();
 * ─────────────────────────────────────────────────────────────────────────
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_tokens', function (Blueprint $table) {

            // The UUID sent from the blade IS the primary key.
            // insertOrIgnore on a duplicate PK returns 0 — that's our guard.
            $table->string('token', 36)->primary();

            // Which form/controller generated this token.
            // Allows filtering/cleanup per module if needed.
            $table->string('form_type', 60)->index();

            // Audit columns — who submitted and from which store.
            $table->unsignedBigInteger('store_id')->index();
            $table->unsignedBigInteger('user_id');

            // Written back after the record is saved so the duplicate
            // redirect message can include the original invoice number.
            $table->string('result_invoice_no', 30)->nullable();

            $table->timestamps(); // created_at used for cleanup scheduling
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_tokens');
    }
};
