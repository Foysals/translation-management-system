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
     *   - idx_locale_code        — single-column filter by locale
     *   - idx_key                — single-column search by translation key
     *   - uidx_locale_key        — composite UNIQUE prevents duplicate key per locale
     *
     * Using a VARCHAR FK to locales.code lets the export query group directly
     * on locale_code without a secondary join to the locales table.
     */
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('locale_code', 10);
            $table->string('key', 255);
            $table->text('value');
            $table->softDeletes();
            $table->timestamps();

            // Individual indexes for single-column filter queries
            $table->index('locale_code', 'idx_locale_code');
            $table->index('key', 'idx_key');

            // Composite unique: one value per key per locale
            $table->unique(['locale_code', 'key'], 'uidx_locale_key');

            // Foreign-key constraint to the locales table
            $table->foreign('locale_code', 'fk_translations_locale')
                ->references('code')
                ->on('locales')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
