<?php

namespace Tests\Feature\Auth;

use App\Mail\VerificationCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegisterAndLoginTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedToken(string $email = 'ana@example.com'): string
    {
        Mail::fake();
        $this->postJson('/api/v1/auth/email/send-code', ['email' => $email])->assertOk();

        $code = null;
        Mail::assertSent(VerificationCodeMail::class, function ($mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $this->postJson('/api/v1/auth/email/verify-code', ['email' => $email, 'code' => $code])
            ->json('verification_token');
    }

    private function registration(array $overrides = []): array
    {
        return [
            'first_names' => 'Ana María',
            'last_names' => 'Pérez López',
            'email' => 'ana@example.com',
            'password' => 'clave2026',
            'password_confirmation' => 'clave2026',
            'province' => 'Los Ríos',
            'address' => 'Av. Principal 123',
            'postal_code' => '120101',
            'birth_date' => '1995-04-10',
            'device_name' => 'iPhone de Ana',
            ...$overrides,
        ];
    }

    public function test_registers_with_a_verified_email_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', $this->registration([
            'verification_token' => $this->verifiedToken(),
        ]));

        $response->assertCreated()
            ->assertJsonPath('is_new_user', true)
            ->assertJsonPath('user.full_name', 'Ana María Pérez López')
            ->assertJsonPath('user.province', 'Los Ríos')
            ->assertJsonPath('user.email_verified', true)
            ->assertJsonPath('user.has_password', true);

        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$response->json('token')])
            ->assertOk()
            ->assertJsonPath('data.email', 'ana@example.com');
    }

    public function test_cannot_register_without_validating_the_email(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registration(['verification_token' => 'inventado']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['verification_token']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_verification_token_works_only_once(): void
    {
        $token = $this->verifiedToken();
        $this->postJson('/api/v1/auth/register', $this->registration(['verification_token' => $token]))->assertCreated();

        $this->postJson('/api/v1/auth/register', $this->registration([
            'email' => 'otra@example.com',
            'verification_token' => $token,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['verification_token']);
    }

    public function test_validates_fields_with_spanish_messages(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registration([
            'verification_token' => 'x',
            'password' => 'corta',
            'password_confirmation' => 'distinta',
            'province' => 'Atlantis',
            'postal_code' => '12',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'password' => 'Las contraseñas no coinciden.',
                'province' => 'Elige una provincia de la lista.',
                'postal_code' => 'El código postal debe tener 6 dígitos.',
            ]);
    }

    public function test_logs_in_with_email_and_password(): void
    {
        User::factory()->create(['email' => 'ana@example.com', 'password' => 'clave2026']);

        $this->postJson('/api/v1/auth/login', [
            'email' => ' ANA@example.com',
            'password' => 'clave2026',
            'device_name' => 'Pixel',
        ])->assertOk()->assertJsonStructure(['token', 'token_expires_at', 'user' => ['id', 'email']]);
    }

    public function test_wrong_password_and_unknown_email_get_the_same_message(): void
    {
        User::factory()->create(['email' => 'ana@example.com', 'password' => 'clave2026']);

        foreach ([['ana@example.com', 'mala123'], ['nadie@example.com', 'clave2026']] as [$email, $password]) {
            $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password, 'device_name' => 'Pixel'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['email' => 'Correo o contraseña incorrectos.']);
        }
    }

    public function test_google_only_account_cannot_log_in_with_password(): void
    {
        User::factory()->google()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.com', 'password' => 'algo1234', 'device_name' => 'Pixel'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Esta cuenta se creó con Google. Usa «Continuar con Google».']);
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        foreach (range(1, 5) as $_) {
            $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.com', 'password' => 'x', 'device_name' => 'Pixel']);
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.com', 'password' => 'x', 'device_name' => 'Pixel'])
            ->assertTooManyRequests();
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->create();
        $phone = $user->createToken('iPhone')->plainTextToken;
        $tablet = $user->createToken('iPad')->plainTextToken;

        $this->postJson('/api/v1/auth/logout', [], ['Authorization' => "Bearer {$phone}"])->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', ['Authorization' => "Bearer {$phone}"])->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', ['Authorization' => "Bearer {$tablet}"])->assertOk();
    }

    public function test_expired_token_is_rejected(): void
    {
        $token = $this->postJson('/api/v1/auth/register', $this->registration([
            'verification_token' => $this->verifiedToken(),
        ]))->json('token');

        $this->travel(31)->days();

        $this->getJson('/api/v1/me', ['Authorization' => "Bearer {$token}"])->assertUnauthorized();
    }

    public function test_updates_the_profile_partially(): void
    {
        $user = User::factory()->create(['province' => 'Pichincha', 'address' => 'Calle 1']);

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/me', ['province' => 'Los Ríos'])
            ->assertOk()
            ->assertJsonPath('data.province', 'Los Ríos')
            ->assertJsonPath('data.address', 'Calle 1');
    }
}
