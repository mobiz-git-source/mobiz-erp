<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-11-21) Standard sea ports (UN/LOCODE, locations marked as ports) and airports (IATA codes) for the freight
 * shipment form. Loads database/data/std_locations.csv into the std_locations table (created if missing). Only that
 * table is touched; it is replaced as a whole, so the command can be run again when a newer list is shipped.
 *
 *   php artisan std-locations:import
 *
 * Sources (free, public): UN/LOCODE code list (UNECE, via github.com/datasets/un-locode) and airport codes
 * (OurAirports, via github.com/datasets/airport-codes).
 */
class StdLocationsImportCommand extends Command
{
    protected $signature = 'std-locations:import';
    protected $description = 'Load the standard sea port (UN/LOCODE) and airport (IATA) codes for freight shipments';

    public function handle(): int
    {
        $file = database_path('data/std_locations.csv');
        $countriesFile = database_path('data/std_countries.csv');
        if (!is_file($file) || !is_file($countriesFile)) {
            $this->error("Missing $file or $countriesFile");
            return self::FAILURE;
        }

        if (!Schema::hasTable('std_locations')) {
            Schema::create('std_locations', function (Blueprint $t) {
                $t->id();
                $t->string('kind', 4);            // sea | air
                $t->string('code', 10);           // AEJEA | DXB
                $t->string('name', 190);
                $t->string('city', 190)->nullable();
                $t->char('country', 2);
                $t->string('country_name', 100)->nullable();
                $t->unique(['kind', 'code']);
                $t->index(['kind', 'name']);
                $t->index(['kind', 'country']);
            });
            $this->info('Created table std_locations.');
        }

        $countries = [];
        $fh = fopen($countriesFile, 'r');
        fgetcsv($fh);
        while (($r = fgetcsv($fh)) !== false) { $countries[$r[0]] = $r[1]; }
        fclose($fh);

        $rows = [];
        $fh = fopen($file, 'r');
        $head = fgetcsv($fh);
        while (($r = fgetcsv($fh)) !== false) {
            $r = array_combine($head, $r);
            $rows[] = [
                'kind' => $r['kind'], 'code' => $r['code'], 'name' => mb_substr($r['name'], 0, 190),
                'city' => $r['city'] !== '' ? mb_substr($r['city'], 0, 190) : null,
                'country' => $r['country'], 'country_name' => $countries[$r['country']] ?? null,
            ];
        }
        fclose($fh);

        try {
            DB::transaction(function () use ($rows) {
                DB::table('std_locations')->delete();
                foreach (array_chunk($rows, 1000) as $chunk) DB::table('std_locations')->insert($chunk);
            });
        } catch (\Throwable $e) {
            Log::error('std-locations:import failed: ' . $e->getMessage());
            $this->error('Import failed (nothing changed): ' . $e->getMessage());
            return self::FAILURE;
        }

        $sea = DB::table('std_locations')->where('kind', 'sea')->count();
        $air = DB::table('std_locations')->where('kind', 'air')->count();
        $this->info("Loaded $sea sea ports and $air airports.");
        return self::SUCCESS;
    }
}
