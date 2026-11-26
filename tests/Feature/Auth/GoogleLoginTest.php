<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\FirebaseIdentity;
use App\Services\Auth\FirebaseNotConfiguredException;
use App\Services\Auth\FirebaseTokenVerifier;
use App\Services\Auth\InvalidFirebaseTokenException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    /** Reemplaza la validación real contra Google por una respuesta fija. */
    private function fakeVerifier(FirebaseIdentity|\Throwable $result): void
    {
        $this->app->instance(FirebaseTokenVerifier::class, new class($result) implements FirebaseTokenVerifier
        {
            public function __construct(private FirebaseIdentity|\Throwable $result) {}

            public function verify(string $idToken): FirebaseIdentity
            {
                return $this->result instanceof \Throwable ? throw $this->result : $this->result;
            }
        });
    }

    private function login(array $extra = []): TestResponse
    {
        return $this->postJson('/api/v1/auth/google', ['id_token' => 'token', 'device_name' => 'Pixel', ...$extra]);
    }

    public function test_creates_the_account_on_first_login(): void
    {
        $this->fakeVerifier(new FirebaseIdentity('uid-1', 'ana@gmail.com', true, 'Ana María Pérez López'));

        $this->login(['province' => 'Guayas'])
            ->assertCreated()
            ->assertJsonPath('is_new_user', true)
            ->assertJsonPath('user.first_names', 'Ana María')
            ->assertJsonPath('user.last_names', 'Pérez López')
            ->assertJsonPath('user.province', 'Guayas')
            ->assertJsonPath('user.has_password', false)
            ->assertJsonPath('user.google_linked', true);
    }

    public function test_returning_user_logs_in_without_creating_another_account(): void
    {
        User::factory()->google('uid-1')->create(['email' => 'ana@gmail.com']);
        $this->fakeVerifier(new FirebaseIdentity('uid-1', 'ana@gmail.com', true, 'Ana'));

        $this->login()->assertOk()->assertJsonPath('is_new_user', false);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_links_google_to_an_existing_password_account_with_the_same_email(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com', 'password' => 'clave2026']);
        $this->fakeVerifier(new FirebaseIdentity('uid-9', 'ana@gmail.com', true, 'Ana'));

        $this->login()
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.has_password', true)
            ->assertJsonPath('user.google_linked', true);
    }

    public function test_rejects_an_invalid_token(): void
    {
        $this->fakeVerifier(new InvalidFirebaseTokenException('firma inválida'));

        $this->login()->assertUnauthorized();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_rejects_an_unverified_google_email(): void
    {
        $this->fakeVerifier(new FirebaseIdentity('uid-1', 'ana@gmail.com', false, 'Ana'));

        $this->login()->assertUnprocessable();
    }

    public function test_reports_when_firebase_is_not_configured(): void
    {
        $this->fakeVerifier(new FirebaseNotConfiguredException('Falta FIREBASE_PROJECT_ID'));

        $this->login()->assertServiceUnavailable();
    }
}
