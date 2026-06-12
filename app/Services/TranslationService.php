<?php

namespace App\Services;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class TranslationService
{
    public function __construct(
        private readonly CacheRepository $cache,
    ) {
    }

    /**
     * @param  array{locale: string, key: string, content: string, tags?: list<string>}  $data
     */
    public function create(array $data): Translation
    {
        return DB::transaction(function () use ($data): Translation {
            $locale = $this->findOrCreateLocale($data['locale']);

            $translation = Translation::query()->create([
                'locale_id' => $locale->id,
                'key' => $data['key'],
                'content' => $data['content'],
            ]);

            $this->syncTags($translation, $data['tags'] ?? []);
            $this->forgetExportCache($locale->code);

            return $translation->load(['locale:id,code', 'tags:id,name']);
        });
    }

    /**
     * @param  array{locale?: string, key?: string, content?: string, tags?: list<string>}  $data
     */
    public function update(Translation $translation, array $data): Translation
    {
        return DB::transaction(function () use ($translation, $data): Translation {
            $originalLocale = $translation->locale()->value('code');

            if (array_key_exists('locale', $data)) {
                $translation->locale()->associate($this->findOrCreateLocale($data['locale']));
            }

            if (array_key_exists('key', $data)) {
                $translation->key = $data['key'];
            }

            if (array_key_exists('content', $data)) {
                $translation->content = $data['content'];
            }

            $translation->save();

            if (array_key_exists('tags', $data)) {
                $this->syncTags($translation, $data['tags']);
            }

            $translation->load(['locale:id,code', 'tags:id,name']);

            if ($originalLocale !== null) {
                $this->forgetExportCache($originalLocale);
            }

            $this->forgetExportCache($translation->locale->code);

            return $translation;
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Paginator<int, Translation>
     */
    public function search(array $filters): Paginator
    {
        return Translation::query()
            ->select(['id', 'uuid', 'locale_id', 'key', 'content'])
            ->with(['locale:id,code', 'tags:id,name'])
            ->forLocale($filters['locale'] ?? null)
            ->withTag($filters['tag'] ?? null)
            ->when($filters['key'] ?? null, function (Builder $query, string $key): void {
                $query->where('key', 'like', "%{$key}%");
            })
            ->when($filters['q'] ?? null, function (Builder $query, string $content): void {
                $query->where('content', 'like', "%{$content}%");
            })
            ->orderBy('key')
            ->simplePaginate(min((int) ($filters['per_page'] ?? 25), 100));
    }

    /**
     * @return array{locale: string, page: int, per_page: int, has_more: bool, data: array<string, string>}
     */
    public function export(string $locale, int $page = 1, int $perPage = 1000): array
    {
        $translations = DB::table('translations')
            ->select(['translations.key', 'translations.content'])
            ->join('locales', 'locales.id', '=', 'translations.locale_id')
            ->where('locales.code', $locale)
            ->orderBy('translations.key')
            ->simplePaginate($perPage, ['translations.key', 'translations.content'], 'page', $page);

        return [
            'locale' => $locale,
            'page' => $translations->currentPage(),
            'per_page' => $translations->perPage(),
            'has_more' => $translations->hasMorePages(),
            'data' => $translations->getCollection()
                ->pluck('content', 'key')
                ->all(),
        ];
    }

    public function forgetExportCache(string $locale): void
    {
        $this->cache->forget($this->exportCacheKey($locale));
    }

    private function findOrCreateLocale(string $code): Locale
    {
        return Locale::query()->firstOrCreate(
            ['code' => $code],
            ['name' => strtoupper($code)],
        );
    }

    /**
     * @param  list<string>  $tags
     */
    private function syncTags(Translation $translation, array $tags): void
    {
        $tagNames = collect($tags)
            ->map(fn (string $tag): string => strtolower(trim($tag)))
            ->filter()
            ->unique()
            ->all();

        if ($tagNames === []) {
            $translation->tags()->sync([]);

            return;
        }

        $existingTags = Tag::query()
            ->whereIn('name', $tagNames)
            ->pluck('id', 'name');

        $missingTags = collect($tagNames)
            ->diff($existingTags->keys())
            ->map(fn (string $tag): array => [
                'name' => $tag,
                'created_at' => now(),
                'updated_at' => now(),
            ])
            ->values()
            ->all();

        if ($missingTags !== []) {
            Tag::query()->insert($missingTags);
        }

        $tagIds = Tag::query()
            ->whereIn('name', $tagNames)
            ->pluck('id')
            ->all();

        $translation->tags()->sync($tagIds);
    }

    private function exportCacheKey(string $locale): string
    {
        return "translations.export.{$locale}";
    }
}
