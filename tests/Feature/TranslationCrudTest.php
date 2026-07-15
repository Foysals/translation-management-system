<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;
    private Locale $locale;
    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user   = User::factory()->create();
        $this->token  = $this->user->createToken('test')->plainTextToken;
        $this->locale = Locale::create(['code' => 'en', 'name' => 'English']);
        $this->tag    = Tag::create(['name' => 'web']);
    }

    private function auth(): static
    {
        return $this->withHeader('Authorization', "Bearer {$this->token}");
    }

    // ── CREATE 

    public function test_can_create_translation(): void
    {
        $response = $this->auth()->postJson('/api/translations', [
            'locale_code' => 'en',
            'key'         => 'btn.save',
            'value'       => 'Save',
            'tags'        => [$this->tag->id],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.locale_code', 'en')
            ->assertJsonPath('data.key', 'btn.save')
            ->assertJsonPath('data.tags.0.name', 'web');

        $this->assertDatabaseHas('translations', ['key' => 'btn.save', 'locale_code' => 'en']);
    }

    public function test_create_rejects_unknown_locale(): void
    {
        $this->auth()->postJson('/api/translations', [
            'locale_code' => 'xx',
            'key'         => 'x.key',
            'value'       => 'x',
        ])->assertStatus(422)
          ->assertJsonPath('errors.locale_code.0', fn ($v) => str_contains($v, 'locale'));
    }

    public function test_create_rejects_duplicate_locale_key(): void
    {
        Translation::create(['locale_code' => 'en', 'key' => 'dup.key', 'value' => 'first']);

        $this->auth()->postJson('/api/translations', [
            'locale_code' => 'en',
            'key'         => 'dup.key',
            'value'       => 'second',
        ])->assertStatus(422);
    }

    // ── READ  

    public function test_can_show_translation(): void
    {
        $t = Translation::create(['locale_code' => 'en', 'key' => 'show.me', 'value' => 'Here']);

        $this->auth()->getJson("/api/translations/{$t->id}")
            ->assertOk()
            ->assertJsonPath('data.key', 'show.me');
    }

    public function test_show_returns_404_for_missing(): void
    {
        $this->auth()->getJson('/api/translations/99999')
            ->assertNotFound();
    }

    // ── UPDATE 

    public function test_can_update_translation_value(): void
    {
        $t = Translation::create(['locale_code' => 'en', 'key' => 'upd.key', 'value' => 'old']);

        $this->auth()->putJson("/api/translations/{$t->id}", ['value' => 'new'])
            ->assertOk()
            ->assertJsonPath('data.value', 'new');
    }

    public function test_update_syncs_tags(): void
    {
        $t   = Translation::create(['locale_code' => 'en', 'key' => 'tag.key', 'value' => 'v']);
        $tag2 = Tag::create(['name' => 'mobile']);

        $this->auth()->putJson("/api/translations/{$t->id}", ['tags' => [$tag2->id]])
            ->assertOk()
            ->assertJsonPath('data.tags.0.name', 'mobile');

        $this->assertDatabaseHas('translation_tag', ['translation_id' => $t->id, 'tag_id' => $tag2->id]);
    }

    // ── DELETE

    public function test_can_soft_delete_translation(): void
    {
        $t = Translation::create(['locale_code' => 'en', 'key' => 'del.key', 'value' => 'bye']);

        $this->auth()->deleteJson("/api/translations/{$t->id}")
            ->assertOk()
            ->assertJson(['message' => 'Translation deleted.']);

        $this->assertSoftDeleted('translations', ['id' => $t->id]);
    }
}
