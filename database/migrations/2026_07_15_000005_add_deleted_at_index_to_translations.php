<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add an index on deleted_at to speed up the soft-delete WHERE clause
     * used in every query (COUNT, SELECT, cursor).
     *
     * Without this index, MySQL performs a full table scan for
     * `WHERE deleted_at IS NULL` on 100 k+ rows.
     */
    public function up(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            $table->index('deleted_at', 'idx_deleted_at');
        });
    }

    public function down(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            $table->dropIndex('idx_deleted_at');
        });
    }
};
