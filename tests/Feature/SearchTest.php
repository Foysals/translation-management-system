<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $user         = User::factory()->create();
        $this->token  = $user->createToken('test')->plainTextToken;

        // Seed fixtures
        Locale::create(['code' => 'en', 'name' => 'English']);
        Locale::create(['code' => 'fr', 'name' => 'French']);
        $mobileTag  = Tag::create(['name' => 'mobile']);
        $webTag     = Tag::create(['name' => 'web']);

        $t1 = Translation::create(['locale_code' => 'en', 'key' => 'btn.save',   'value' => 'Save']);
        $t2 = Translation::create(['locale_code' => 'en', 'key' => 'btn.cancel', 'value' => 'Cancel']);
        $t3 = Translation::create(['locale_code' => 'fr', 'key' => 'btn.save',   'value' => 'Enregistrer']);

        $t1->tags()->attach($mobileTag->id);
        $t2->tags()->attach($webTag->id);
        $t3->tags()->attach($mobileTag->id);
    }

    private function auth(): static
    {
        return $this->withHeader('Authorization', "Bearer {$this->token}");
    }

    public function test_filter_by_locale(): void
    {
        $response = $this->auth()->getJson('/api/translations?locale=fr');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('fr', $data[0]['locale_code']);
    }

    public function test_filter_by_key_partial(): void
    {
        $response = $this->auth()->getJson('/api/translations?key=btn&locale=en');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(2, $data);
    }

    public function test_filter_by_tag(): void
    {
        $response = $this->auth()->getJson('/api/translations?tag=mobile');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(2, $data);
        foreach ($data as $item) {
            $tagNames = array_column($item['tags'], 'name');
            $this->assertContains('mobile', $tagNames);
        }
    }

    public function test_filter_by_locale_and_key(): void
    {
        $response = $this->auth()->getJson('/api/translations?locale=en&key=btn');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_pagination_respects_per_page(): void
    {
        $response = $this->auth()->getJson('/api/translations?per_page=2');

        $response->assertOk()
            ->assertJsonPath('meta.per_page', 2);
    }

    public function test_per_page_capped_at_100(): void
    {
        $response = $this->auth()->getJson('/api/translations?per_page=500');

        $response->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }
}
