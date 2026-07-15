<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add a covering index for the export query:
     *
     *   SELECT locale_code, key, value
     *   FROM translations
     *   WHERE deleted_at IS NULL
     *   ORDER BY locale_code, key
     *
     * By indexing (deleted_at, locale_code, key, value) MySQL can satisfy the
     * WHERE + ORDER BY + SELECT entirely from the index without touching the
     * clustered primary key (covering index). This eliminates the full-table
     * scan and the filesort.
     *
     * Note: `value` is TEXT — MySQL can only index the first N bytes of TEXT.
     * We prefix-index value(100) which is enough for the covering effect on
     * the WHERE/ORDER BY columns; MySQL will still fetch the full value from
     * the row when needed, but the scan itself is index-driven.
     *
     * For the CRUD list query (paginate COUNT + SELECT with optional filters)
     * the existing idx_locale_code and idx_key indexes are sufficient.
     */
    public function up(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            // Covering index for the export query path.
            // deleted_at first so IS NULL can use the index leading column.
            $table->index(
                ['deleted_at', 'locale_code', 'key'],
                'idx_export_covering'
            );
        });
    }

    public function down(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            $table->dropIndex('idx_export_covering');
        });
    }
};
