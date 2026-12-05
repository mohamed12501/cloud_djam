<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive, non-destructive: enforces the "department names are unique" rule at the database
 * level. If duplicate names already exist the index is NOT added (so deployments never fail);
 * the application-level validation still applies, and the migration logs a warning.
 */
return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicates = DB::table('departments')
            ->select('name')
            ->groupBy('name')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            logger()->warning('departments.name has duplicate values; unique index not created.');

            return;
        }

        if (Schema::hasIndex('departments', 'departments_name_unique')) {
            return;
        }

        Schema::table('departments', function (Blueprint $table) {
            $table->unique('name');
        });
    }

    public function down(): void
    {
        if (Schema::hasIndex('departments', 'departments_name_unique')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->dropUnique(['name']);
            });
        }
    }
};
