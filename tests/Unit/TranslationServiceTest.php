<?php

namespace Tests\Unit;

use App\Models\Locale;
use App\Models\Translation;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_returns_key_value_map_for_locale(): void
    {
        $locale = Locale::factory()->create(['code' => 'fr']);

        Translation::factory()->create([
            'locale_id' => $locale->id,
            'key' => 'nav.home',
            'content' => 'Accueil',
        ]);

        $payload = app(TranslationService::class)->export('fr');

        $this->assertSame('fr', $payload['locale']);
        $this->assertSame(1, $payload['page']);
        $this->assertSame(1000, $payload['per_page']);
        $this->assertFalse($payload['has_more']);
        $this->assertSame(['nav.home' => 'Accueil'], $payload['data']);
    }

    public function test_create_translation_without_tags_keeps_tag_relation_empty(): void
    {
        $translation = app(TranslationService::class)->create([
            'locale' => 'en',
            'key' => 'footer.copy',
            'content' => 'Copyright',
        ]);

        $this->assertSame([], $translation->tags->pluck('name')->all());
    }
}
