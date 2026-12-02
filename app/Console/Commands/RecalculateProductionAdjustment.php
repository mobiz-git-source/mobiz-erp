<?php

namespace App\Console\Commands;

use App\Http\Controllers\MobizErpController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Recalculation worker for Production Adjustments (corrections). Only one runs
 * at a time; it takes every queued adjustment in one cogs:fix-wrong-amounts run
 * from the earliest production date. Started in the background by the
 * adjustment screen; by hand:
 *   php artisan production-adjustment:recalculate        (run the queue)
 *   php artisan production-adjustment:recalculate 12     (queue #12, then run)
 */
class RecalculateProductionAdjustment extends Command
{
    protected $signature = 'production-adjustment:recalculate {id? : production_adjustments.id to queue first}';

    protected $description = 'Recalculate cost / GL / COGS after production adjustments (one worker at a time)';

    public function handle(): int
    {
        $id = $this->argument('id');
        if ($id) {
            DB::table('production_adjustments')->where('id', (int) $id)
                ->where(fn ($q) => $q->whereNull('cascade_status')->orWhere('cascade_status', '!=', 'running'))
                ->update(['cascade_status' => 'queued', 'updated_at' => now()]);
        }
        $this->info('Recalculation worker started ' . now());
        app(MobizErpController::class)->production_paRunQueue();
        $this->info('Recalculation worker finished ' . now() . ' (or another worker is already running)');
        return self::SUCCESS;
    }
}
