<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_translation_endpoints_require_authentication(): void
    {
        $this->getJson('/api/translations')->assertUnauthorized();
    }

    public function test_user_can_create_view_update_and_search_translations(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $translationUuid = $this->postJson('/api/translations', [
            'locale' => 'en',
            'key' => 'home.hero.title',
            'content' => 'Welcome home',
            'tags' => ['web', 'desktop'],
        ])
            ->assertCreated()
            ->assertJsonMissingPath('data.id')
            ->assertJsonMissingPath('data.created_at')
            ->assertJsonMissingPath('data.updated_at')
            ->assertJsonStructure(['data' => ['uuid', 'locale', 'key', 'content', 'tags']])
            ->assertJsonPath('data.locale', 'en')
            ->assertJsonPath('data.key', 'home.hero.title')
            ->json('data.uuid');

        $this->getJson("/api/translations/{$translationUuid}")
            ->assertOk()
            ->assertJsonMissingPath('data.id')
            ->assertJsonMissingPath('data.created_at')
            ->assertJsonMissingPath('data.updated_at')
            ->assertJsonPath('data.content', 'Welcome home')
            ->assertJsonPath('data.tags.0', 'web');

        $this->patchJson("/api/translations/{$translationUuid}", [
            'locale' => 'fr',
            'key' => 'home.hero.heading',
            'content' => 'Updated welcome',
            'tags' => ['mobile'],
        ])
            ->assertOk()
            ->assertJsonPath('data.locale', 'fr')
            ->assertJsonPath('data.key', 'home.hero.heading')
            ->assertJsonPath('data.content', 'Updated welcome')
            ->assertJsonPath('data.tags.0', 'mobile');

        $this->getJson('/api/translations?locale=fr&tag=mobile&key=hero.heading&q=Updated')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.id')
            ->assertJsonMissingPath('data.0.created_at')
            ->assertJsonMissingPath('data.0.updated_at')
            ->assertJsonPath('data.0.key', 'home.hero.heading');
    }

    public function test_export_endpoint_returns_updated_flat_translation_payload(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $locale = Locale::factory()->create(['code' => 'en']);
        $translation = Translation::factory()->create([
            'locale_id' => $locale->id,
            'key' => 'button.save',
            'content' => 'Save',
        ]);
        $translation->tags()->attach(Tag::factory()->create(['name' => 'web']));

        $export = $this->getJson('/api/translations/export/en')
            ->assertOk()
            ->assertJsonPath('locale', 'en')
            ->assertJsonPath('page', 1)
            ->assertJsonPath('per_page', 1000)
            ->assertJsonPath('has_more', false);

        $this->assertSame('Save', $export->json('data')['button.save']);

        $this->patchJson("/api/translations/{$translation->uuid}", [
            'content' => 'Save now',
        ])->assertOk();

        $updatedExport = $this->getJson('/api/translations/export/en')
            ->assertOk();

        $this->assertSame('Save now', $updatedExport->json('data')['button.save']);
    }
}
