<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_endpoint_stays_under_200ms_with_seeded_dataset(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->seedTranslations(3000);

        $startedAt = hrtime(true);

        $this->getJson('/api/translations?tag=web&key=screen&per_page=25')
            ->assertOk()
            ->assertJsonCount(25, 'data');

        $this->assertLessThan(200.0, $this->millisecondsSince($startedAt));
    }

    public function test_export_endpoint_stays_under_500ms_with_seeded_dataset(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->seedTranslations(3000);

        $startedAt = hrtime(true);

        $this->getJson('/api/translations/export/en?per_page=1000')
            ->assertOk()
            ->assertJsonPath('locale', 'en')
            ->assertJsonPath('per_page', 1000);

        $this->assertLessThan(500.0, $this->millisecondsSince($startedAt));
    }

    private function seedTranslations(int $count): void
    {
        $this->artisan('translations:seed', ['count' => $count, '--chunk' => 1000])
            ->assertSuccessful();
    }

    private function millisecondsSince(int $startedAt): float
    {
        return (hrtime(true) - $startedAt) / 1_000_000;
    }
}
