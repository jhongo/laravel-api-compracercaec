<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_uploads_a_photo_and_returns_a_signed_url(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post('/api/v1/me/avatar', [
            'avatar' => UploadedFile::fake()->image('foto.jpg', 2000, 1500),
        ], ['Accept' => 'application/json'])->assertOk();

        $url = $response->json('data.avatar_url');
        $this->assertNotNull($url);
        $this->assertStringContainsString('signature=', $url);

        $user->refresh();
        Storage::disk('local')->assertExists($user->avatar_path);

        // Se reduce a 512 px por el lado mayor.
        [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($user->avatar_path));
        $this->assertSame([512, 384], [$width, $height]);

        // La URL firmada se abre sin token.
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_url_without_valid_signature_is_rejected(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('a.png', 300, 300)], ['Accept' => 'application/json'])->assertOk();

        $this->get("/api/v1/avatars/{$user->id}")->assertForbidden();
        $this->get("/api/v1/avatars/{$user->id}?v=1&signature=falsa")->assertForbidden();
    }

    public function test_replacing_the_photo_deletes_the_previous_file(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json']);
        $first = $user->refresh()->avatar_path;

        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('b.jpg')], ['Accept' => 'application/json']);
        $second = $user->refresh()->avatar_path;

        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);
    }

    public function test_deletes_the_photo(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json']);
        $path = $user->refresh()->avatar_path;

        $this->deleteJson('/api/v1/me/avatar')->assertOk()->assertJsonPath('data.avatar_url', null);

        Storage::disk('local')->assertMissing($path);
    }

    public function test_rejects_files_that_are_not_images(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->post('/api/v1/me/avatar', [
            'avatar' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('avatar');
    }

    public function test_requires_authentication(): void
    {
        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json'])
            ->assertUnauthorized();
    }

    public function test_deleting_the_account_deletes_the_photo(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->post('/api/v1/me/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json']);
        $path = $user->refresh()->avatar_path;

        $user->delete();

        Storage::disk('local')->assertMissing($path);
    }
}
