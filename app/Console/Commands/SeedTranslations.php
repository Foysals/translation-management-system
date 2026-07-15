<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:seed
                            {--count=100000 : Total number of translation records to insert}
                            {--chunk=1000   : Number of records per bulk INSERT}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed the database with a large number of translation records for performance testing.';

    /**
     * The locale codes that must already exist in the `locales` table.
     * The command will auto-insert them if missing.
     *
     * @var list<array{code: string, name: string}>
     */
    private const LOCALES = [
        ['code' => 'en', 'name' => 'English'],
        ['code' => 'fr', 'name' => 'French'],
        ['code' => 'es', 'name' => 'Spanish'],
        ['code' => 'de', 'name' => 'German'],
        ['code' => 'pt', 'name' => 'Portuguese'],
    ];

    /**
     * Tag names to assign round-robin to translations.
     *
     * @var list<string>
     */
    private const TAG_NAMES = ['mobile', 'web', 'desktop', 'api', 'admin'];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count     = (int) $this->option('count');
        $chunkSize = (int) $this->option('chunk');

        $this->info("Seeding {$count} translations in chunks of {$chunkSize}…");

        // ── 1. Ensure locales exist ────────────────────────────────────────
        $this->ensureLocales();
        $localeCodes = array_column(self::LOCALES, 'code');

        // ── 2. Ensure tags exist ───────────────────────────────────────────
        $tagIds = $this->ensureTags();

        // ── 3. Bulk-insert translations ────────────────────────────────────
        $now        = now()->toDateTimeString();
        $bar        = $this->output->createProgressBar($count);
        $inserted   = 0;
        $keyCounter = 0;
        $localeCount = count($localeCodes);
        $tagCount    = count($tagIds);

        while ($inserted < $count) {
            $rows    = [];
            $pivotRows = [];
            $batchSize = min($chunkSize, $count - $inserted);

            for ($i = 0; $i < $batchSize; $i++, $keyCounter++) {
                $locale = $localeCodes[$keyCounter % $localeCount];
                $rows[] = [
                    'locale_code' => $locale,
                    'key'         => "translation.key.{$keyCounter}",
                    'value'       => "Translated value #{$keyCounter} in {$locale}",
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }

            // Use a transaction per chunk so we can batch the pivot inserts too.
            DB::transaction(function () use ($rows, $tagIds, $tagCount, &$pivotRows): void {
                // Bulk insert translations.
                DB::table('translations')->insert($rows);

                // Get the IDs just inserted (last N ids).
                $lastId  = DB::table('translations')->max('id');
                $firstId = $lastId - count($rows) + 1;

                // Assign one tag per translation (round-robin), bulk-inserted.
                for ($id = $firstId; $id <= $lastId; $id++) {
                    $pivotRows[] = [
                        'translation_id' => $id,
                        'tag_id'         => $tagIds[($id - 1) % $tagCount],
                    ];
                }

                DB::table('translation_tag')->insert($pivotRows);
            });

            $inserted += $batchSize;
            $bar->advance($batchSize);
        }

        $bar->finish();
        $this->newLine();
        $this->info("Done. {$inserted} translations seeded.");

        return self::SUCCESS;
    }

    /**
     * Insert any missing locales.
     */
    private function ensureLocales(): void
    {
        $existing = DB::table('locales')->pluck('code')->toArray();

        $missing = array_filter(self::LOCALES, fn ($l) => ! in_array($l['code'], $existing, true));

        if ($missing !== []) {
            $now = now()->toDateTimeString();
            DB::table('locales')->insert(
                array_map(fn ($l) => array_merge($l, ['created_at' => $now, 'updated_at' => $now]), $missing)
            );
            $this->line('Inserted missing locales: '.implode(', ', array_column($missing, 'code')));
        }
    }

    /**
     * Insert any missing tags and return all tag IDs as an indexed list.
     *
     * @return list<int>
     */
    private function ensureTags(): array
    {
        $existing = DB::table('tags')->pluck('id', 'name')->toArray();
        $now      = now()->toDateTimeString();

        foreach (self::TAG_NAMES as $name) {
            if (! isset($existing[$name])) {
                DB::table('tags')->insert(['name' => $name, 'created_at' => $now, 'updated_at' => $now]);
                $existing[$name] = DB::getPdo()->lastInsertId();
            }
        }

        return array_values(
            array_intersect_key($existing, array_flip(self::TAG_NAMES))
        );
    }
}
