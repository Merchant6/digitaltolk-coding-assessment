<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedTranslationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_command_populates_translations_in_bulk(): void
    {
        $this->artisan('translations:seed', ['count' => 25, '--chunk' => 10])
            ->assertSuccessful();

        $this->assertDatabaseCount('translations', 25);
        $this->assertDatabaseHas('tags', ['name' => 'web']);
        $this->assertDatabaseHas('locales', ['code' => 'en']);
    }
}
