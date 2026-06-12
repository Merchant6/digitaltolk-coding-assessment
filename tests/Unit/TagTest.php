<?php

namespace Tests\Unit;

use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_belongs_to_many_translations(): void
    {
        $tag = Tag::factory()->create();
        $translation = Translation::factory()->create();

        $tag->translations()->attach($translation);

        $this->assertTrue($tag->translations->contains($translation));
    }
}
