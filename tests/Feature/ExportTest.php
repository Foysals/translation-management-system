<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $user        = User::factory()->create();
        $this->token = $user->createToken('test')->plainTextToken;

        Locale::create(['code' => 'en', 'name' => 'English']);
        Locale::create(['code' => 'fr', 'name' => 'French']);

        Translation::create(['locale_code' => 'en', 'key' => 'btn.save',   'value' => 'Save']);
        Translation::create(['locale_code' => 'en', 'key' => 'btn.cancel', 'value' => 'Cancel']);
        Translation::create(['locale_code' => 'fr', 'key' => 'btn.save',   'value' => 'Enregistrer']);
    }

    private function auth(): static
    {
        return $this->withHeader('Authorization', "Bearer {$this->token}");
    }

    public function test_export_requires_auth(): void
    {
        $this->getJson('/api/export')->assertStatus(401);
    }

    public function test_export_returns_all_locales_grouped(): void
    {
        $response = $this->auth()->getJson('/api/export');

        $response->assertOk();
        $body = $response->json();

        $this->assertArrayHasKey('en', $body);
        $this->assertArrayHasKey('fr', $body);
        $this->assertSame('Save', $body['en']['btn.save']);
        $this->assertSame('Enregistrer', $body['fr']['btn.save']);
    }

    public function test_export_filtered_by_locale(): void
    {
        $response = $this->auth()->getJson('/api/export?locale=en');

        $response->assertOk();
        $body = $response->json();

        $this->assertArrayHasKey('locale', $body);
        $this->assertSame('en', $body['locale']);
        $this->assertArrayHasKey('translations', $body);
        $this->assertSame('Save', $body['translations']['btn.save']);
        $this->assertSame('Cancel', $body['translations']['btn.cancel']);
        // No French keys in this response
        $this->assertArrayNotHasKey('fr', $body);
    }

    public function test_export_excludes_soft_deleted_translations(): void
    {
        $t = Translation::where('key', 'btn.cancel')->first();
        $t->delete(); // soft delete

        $response = $this->auth()->getJson('/api/export?locale=en');

        $body = $response->json('translations');
        $this->assertArrayNotHasKey('btn.cancel', $body);
        $this->assertArrayHasKey('btn.save', $body);
    }
}
