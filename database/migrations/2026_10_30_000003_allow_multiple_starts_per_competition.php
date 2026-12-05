<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // The composite UNIQUE index is also the supporting index for
        // registration_id's foreign key in MySQL/InnoDB. Create the
        // replacement first; otherwise MySQL refuses to drop the UNIQUE key.
        Schema::table('competition_entries', function (Blueprint $table) {
            if (! Schema::hasIndex('competition_entries', 'competition_entries_registration_id_index')) {
                $table->index('registration_id', 'competition_entries_registration_id_index');
            }
        });

        if (Schema::hasIndex('competition_entries', 'competition_entries_registration_id_competition_id_unique')) {
            Schema::table('competition_entries', function (Blueprint $table) {
                $table->dropUnique('competition_entries_registration_id_competition_id_unique');
            });
        }

        // Keep a useful composite lookup index after removing uniqueness.
        if (! Schema::hasIndex('competition_entries', 'competition_entries_registration_id_competition_id_index')) {
            Schema::table('competition_entries', function (Blueprint $table) {
                $table->index(['registration_id', 'competition_id'], 'competition_entries_registration_id_competition_id_index');
            });
        }
    }

    public function down(): void
    {
        $duplicates = DB::table('competition_entries')
            ->select('registration_id', 'competition_id')
            ->groupBy('registration_id', 'competition_id')
            ->havingRaw('COUNT(*) > 1')
            ->limit(1)
            ->exists();

        if ($duplicates) {
            throw new RuntimeException('Nie można przywrócić UNIQUE: competition_entries zawiera wielokrotne starty. Usuń lub przenieś duplikaty świadomie przed rollbackiem.');
        }

        Schema::table('competition_entries', function (Blueprint $table) {
            if (! Schema::hasIndex('competition_entries', 'competition_entries_registration_id_competition_id_unique')) {
                $table->unique(['registration_id', 'competition_id'], 'competition_entries_registration_id_competition_id_unique');
            }
        });

        if (Schema::hasIndex('competition_entries', 'competition_entries_registration_id_competition_id_index')) {
            Schema::table('competition_entries', function (Blueprint $table) {
                $table->dropIndex('competition_entries_registration_id_competition_id_index');
            });
        }

        if (Schema::hasIndex('competition_entries', 'competition_entries_registration_id_index')) {
            Schema::table('competition_entries', function (Blueprint $table) {
                $table->dropIndex('competition_entries_registration_id_index');
            });
        }
    }
};
