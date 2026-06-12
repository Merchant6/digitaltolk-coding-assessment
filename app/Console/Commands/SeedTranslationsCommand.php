<?php

namespace App\Console\Commands;

use App\Models\Locale;
use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SeedTranslationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:seed {count=100000 : Number of translations to create} {--chunk=1000 : Insert chunk size}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populate the database with translation records for scalability testing.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = max((int) $this->argument('count'), 1);
        $chunkSize = max((int) $this->option('chunk'), 100);
        $now = now();

        $locales = collect(['en', 'fr', 'es'])->mapWithKeys(
            fn (string $code): array => [
                $code => Locale::query()->firstOrCreate(
                    ['code' => $code],
                    ['name' => strtoupper($code)],
                )->id,
            ],
        );

        $tags = collect(['mobile', 'desktop', 'web'])->mapWithKeys(
            fn (string $tag): array => [
                $tag => Tag::query()->firstOrCreate(['name' => $tag])->id,
            ],
        );

        $this->output->progressStart($count);

        for ($offset = 0; $offset < $count; $offset += $chunkSize) {
            $limit = min($chunkSize, $count - $offset);
            $translations = [];
            $keysByLocale = [];

            for ($i = 0; $i < $limit; $i++) {
                $number = $offset + $i + 1;
                $locale = $locales->keys()[$number % $locales->count()];
                $key = sprintf('screen.%d.label.%d', intdiv($number, 20), $number);

                $translations[] = [
                    'uuid' => (string) Str::uuid(),
                    'locale_id' => $locales[$locale],
                    'key' => $key,
                    'content' => "Translation value {$number} for {$locale}",
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $keysByLocale[$locale][] = $key;
            }

            DB::transaction(function () use ($translations, $keysByLocale, $locales, $tags, $now): void {
                DB::table('translations')->insertOrIgnore($translations);

                $pivotRows = [];

                foreach ($keysByLocale as $locale => $keys) {
                    DB::table('translations')
                        ->select(['id', 'key'])
                        ->where('locale_id', $locales[$locale])
                        ->whereIn('key', $keys)
                        ->orderBy('id')
                        ->get()
                        ->each(function (object $translation) use (&$pivotRows, $tags, $now): void {
                            $tagId = $tags[$translation->id % 3 === 0 ? 'mobile' : ($translation->id % 3 === 1 ? 'desktop' : 'web')];

                            $pivotRows[] = [
                                'tag_id' => $tagId,
                                'translation_id' => $translation->id,
                            ];
                        });
                }

                if ($pivotRows !== []) {
                    DB::table('tag_translation')->insertOrIgnore($pivotRows);
                }
            });

            $this->output->progressAdvance($limit);
        }

        $this->output->progressFinish();
        $this->components->info("Seeded {$count} translation records.");

        return self::SUCCESS;
    }
}
