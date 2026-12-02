<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * payroll_deduction.date is currently a varchar column, and every
     * insert into it (POS "Sale to Employee", and presumably the purchase/
     * loan paths too) ends up storing a full "Y-m-d H:i:s" string (e.g.
     * "2026-09-23 00:00:00") because Eloquent stringifies whatever Carbon
     * instance it's handed via __toString(), which always includes the
     * time - there's no cast on this column to stop that. It's a date
     * field; it should hold a date, and the column should enforce that.
     *
     * This migration:
     *   1. Normalizes every existing value down to just its date portion
     *      (first 10 chars, "Y-m-d") - covers rows already stored as
     *      "Y-m-d H:i:s" (the common case above) as well as any stored in
     *      other datetime-ish string forms with a 10-char date prefix.
     *   2. Converts '' to NULL, since an empty string isn't a valid DATE.
     *   3. Alters the column itself from VARCHAR to DATE, so this can't
     *      regress - a future insert with a full datetime string will be
     *      truncated to its date part by MySQL itself, not left as free text.
     */
    public function up(): void
    {
        DB::statement("UPDATE payroll_deduction SET `date` = NULL WHERE `date` = ''");

        DB::statement("UPDATE payroll_deduction SET `date` = SUBSTRING(`date`, 1, 10) WHERE `date` IS NOT NULL AND LENGTH(`date`) > 10");

        DB::statement('ALTER TABLE payroll_deduction MODIFY `date` DATE NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE payroll_deduction MODIFY `date` VARCHAR(30) NULL');
    }
};
