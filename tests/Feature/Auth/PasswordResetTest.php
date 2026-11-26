<?php

namespace Tests\Feature\Auth;

use App\Mail\VerificationCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function sendCode(string $email): string
    {
        $this->postJson('/api/v1/auth/password/send-code', ['email' => $email])->assertOk();

        $code = null;
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return $mail->isPasswordReset();
        });

        return $code;
    }

    private function resetToken(string $email): string
    {
        $code = $this->sendCode($email);

        return $this->postJson('/api/v1/auth/password/verify-code', ['email' => $email, 'code' => $code])
            ->assertOk()
            ->json('reset_token');
    }

    public function test_full_flow_changes_password_revokes_sessions_and_signs_in(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com', 'password' => 'vieja1234']);
        $user->createToken('Otro teléfono');

        $token = $this->resetToken('Ana@Example.com ');

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'ana@example.com',
            'reset_token' => $token,
            'password' => 'nueva2026',
            'password_confirmation' => 'nueva2026',
            'device_name' => 'iPhone de Ana',
        ])->assertOk()->assertJsonStructure(['token', 'user' => ['email']]);

        $user->refresh();
        $this->assertTrue(Hash::check('nueva2026', $user->password));
        // Solo queda la sesión nueva.
        $this->assertSame(['iPhone de Ana'], $user->tokens()->pluck('name')->all());

        $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.com', 'password' => 'nueva2026', 'device_name' => 'x'])
            ->assertOk();
    }

    public function test_unknown_email_gets_the_same_answer_but_no_mail(): void
    {
        $this->postJson('/api/v1/auth/password/send-code', ['email' => 'nadie@example.com'])
            ->assertOk()
            ->assertJsonPath('message', 'Si hay una cuenta con ese correo, te enviamos un código de 6 dígitos.');

        Mail::assertNothingSent();
        $this->assertSame(0, EmailVerificationCode::count());
    }

    public function test_reset_token_works_only_once(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);
        $token = $this->resetToken('ana@example.com');
        $body = [
            'email' => 'ana@example.com',
            'reset_token' => $token,
            'password' => 'nueva2026',
            'password_confirmation' => 'nueva2026',
            'device_name' => 'iPhone',
        ];

        $this->postJson('/api/v1/auth/password/reset', $body)->assertOk();
        $this->postJson('/api/v1/auth/password/reset', $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reset_token');
    }

    public function test_register_and_reset_codes_are_not_interchangeable(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);
        $code = $this->sendCode('ana@example.com');

        // Un código de recuperación no valida un registro…
        $this->postJson('/api/v1/auth/email/verify-code', ['email' => 'ana@example.com', 'code' => $code])
            ->assertUnprocessable();

        // …y sigue sirviendo para lo que fue enviado.
        $this->postJson('/api/v1/auth/password/verify-code', ['email' => 'ana@example.com', 'code' => $code])
            ->assertOk();
    }

    public function test_new_password_follows_the_same_rules(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);
        $token = $this->resetToken('ana@example.com');

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'ana@example.com',
            'reset_token' => $token,
            'password' => 'corta',
            'password_confirmation' => 'otra',
            'device_name' => 'iPhone',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_google_account_can_set_a_password(): void
    {
        $user = User::factory()->google('uid-123')->create(['email' => 'g@example.com', 'password' => null]);
        $token = $this->resetToken('g@example.com');

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'g@example.com',
            'reset_token' => $token,
            'password' => 'nueva2026',
            'password_confirmation' => 'nueva2026',
            'device_name' => 'iPhone',
        ])->assertOk()->assertJsonPath('user.has_password', true);

        $this->assertTrue($user->fresh()->hasPassword());
    }

    public function test_wrong_code_counts_attempts(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);
        $this->sendCode('ana@example.com');

        $this->postJson('/api/v1/auth/password/verify-code', ['email' => 'ana@example.com', 'code' => '000000'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }
}
