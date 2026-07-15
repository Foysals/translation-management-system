<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Index strategy:
     *   - PRIMARY KEY (translation_id, tag_id) — covers forward lookup (all tags
     *     for a given translation), used by eager loading.
     *   - idx_tag_id                           — reverse lookup (all translations
     *     for a given tag), used by the search/filter query.
     */
    public function up(): void
    {
        Schema::create('translation_tag', function (Blueprint $table) {
            $table->unsignedBigInteger('translation_id');
            $table->unsignedBigInteger('tag_id');

            $table->primary(['translation_id', 'tag_id']);
            $table->index('tag_id', 'idx_tag_id');

            $table->foreign('translation_id', 'fk_tt_translation')
                ->references('id')
                ->on('translations')
                ->cascadeOnDelete();

            $table->foreign('tag_id', 'fk_tt_tag')
                ->references('id')
                ->on('tags')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_tag');
    }
};
