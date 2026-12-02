<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Splits the storage/temp line and the "Made in ..." line out of
 * store.label_print_text / label_print_text_export / label_print_text_private
 * into their own columns, so the label can print them even when a production
 * has "Manufacturer details" switched off (e.g. Kazakhstan orders).
 *
 * Before (one column):
 *   Keep in a cool dry place (Temp: 18-20C, RH<60%)
 *   Manufactured by: ... (address, tel, email, website)
 *   Made in U.A.E
 *
 * After:
 *   label_storage_text      = "Keep in a cool dry place (Temp: 18-20C, RH<60%)"
 *   label_print_text*       = "Manufactured by: ..." (manufacturer details only)
 *   label_origin_text       = "Made in U.A.E"
 *
 * Only a FIRST line starting with "Keep" and a LAST line starting with
 * "Made in" are moved; any other text is left untouched. The relay bridge
 * puts the three parts back together in the same order, so labels look
 * exactly as before when manufacturer details are on.
 */
return new class extends Migration
{
    private array $textColumns = ['label_print_text', 'label_print_text_export', 'label_print_text_private'];

    public function up(): void
    {
        Schema::table('store', function (Blueprint $table) {
            $table->string('label_storage_text', 255)->nullable()->after('label_print_text_private');
            $table->string('label_origin_text', 100)->nullable()->after('label_storage_text');
        });

        foreach (DB::table('store')->get() as $store) {
            $storage = null;
            $origin  = null;
            $updates = [];

            foreach ($this->textColumns as $col) {
                $text = $store->$col ?? null;
                if ($text === null || trim($text) === '') {
                    continue;
                }

                // Labels are stored with either literal "\n" (backslash-n) or real
                // newlines - keep whichever this row uses when re-joining.
                $sep   = str_contains($text, '\\n') ? '\\n' : "\n";
                $lines = preg_split('/\\\\n|\r?\n/', $text);

                if ($lines && preg_match('/^\s*keep\b/i', $lines[0])) {
                    $first   = trim(array_shift($lines));
                    $storage = $storage ?? $first;
                }
                // drop trailing blank lines before checking the last one
                while ($lines && trim(end($lines)) === '') {
                    array_pop($lines);
                }
                if ($lines && preg_match('/^\s*made in\b/i', end($lines))) {
                    $origin = $origin ?? trim(array_pop($lines));
                }

                $updates[$col] = implode($sep, $lines);
            }

            if ($storage !== null) $updates['label_storage_text'] = $storage;
            $updates['label_origin_text'] = $origin ?? 'Made in U.A.E';

            DB::table('store')->where('id', $store->id)->update($updates);
        }
    }

    public function down(): void
    {
        // Put the storage line back on top and the origin line at the bottom.
        foreach (DB::table('store')->get() as $store) {
            $updates = [];
            foreach ($this->textColumns as $col) {
                $text = $store->$col ?? null;
                if ($text === null || trim($text) === '') {
                    continue;
                }
                $sep   = str_contains($text, '\\n') ? '\\n' : "\n";
                $parts = array_filter([$store->label_storage_text, $text, $store->label_origin_text],
                    fn ($p) => $p !== null && trim($p) !== '');
                $updates[$col] = implode($sep, $parts);
            }
            if ($updates) {
                DB::table('store')->where('id', $store->id)->update($updates);
            }
        }

        Schema::table('store', function (Blueprint $table) {
            $table->dropColumn(['label_storage_text', 'label_origin_text']);
        });
    }
};
