<?php

namespace Tests\Feature\Auth;

use App\Mail\VerificationCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class EmailCodeTest extends TestCase
{
    use RefreshDatabase;

    private ?string $sentCode = null;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function sendCode(string $email = 'ana@example.com'): string
    {
        $this->postJson('/api/v1/auth/email/send-code', ['email' => $email])->assertOk();

        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) {
            $this->sentCode = $mail->code;

            return true;
        });

        return $this->sentCode;
    }

    public function test_sends_a_six_digit_code_and_stores_only_its_hash(): void
    {
        $code = $this->sendCode('Ana@Example.com ');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        Mail::assertSent(VerificationCodeMail::class, fn ($mail) => $mail->hasTo('ana@example.com'));

        $stored = EmailVerificationCode::sole();
        $this->assertSame('ana@example.com', $stored->email);
        $this->assertNotSame($code, $stored->code_hash);
    }

    public function test_rejects_an_email_that_already_has_an_account(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/v1/auth/email/send-code', ['email' => 'ana@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Ya existe una cuenta con este correo. Inicia sesión.']);

        Mail::assertNothingSent();
    }

    public function test_allows_only_one_send_per_minute_for_the_same_email(): void
    {
        $this->sendCode();

        $this->postJson('/api/v1/auth/email/send-code', ['email' => 'ana@example.com'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_correct_code_returns_a_verification_token(): void
    {
        $code = $this->sendCode();

        $this->postJson('/api/v1/auth/email/verify-code', ['email' => 'ana@example.com', 'code' => $code])
            ->assertOk()
            ->assertJsonStructure(['verification_token', 'expires_in']);
    }

    public function test_wrong_code_counts_attempts_and_blocks_after_five(): void
    {
        $code = $this->sendCode();
        $wrong = $code === '111111' ? '222222' : '111111';

        $this->postJson('/api/v1/auth/email/verify-code', ['email' => 'ana@example.com', 'code' => $wrong])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code' => 'Código incorrecto. Te quedan 4 intentos.']);

        EmailVerificationCode::query()->update(['attempts' => 5]);

        // Ni siquiera el código correcto sirve después de agotar los intentos.
        $this->postJson('/api/v1/auth/email/verify-code', ['email' => 'ana@example.com', 'code' => $code])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code' => 'Demasiados intentos. Solicita un código nuevo.']);
    }

    public function test_expired_code_is_rejected(): void
    {
        $code = $this->sendCode();
        $this->travel(11)->minutes();

        $this->postJson('/api/v1/auth/email/verify-code', ['email' => 'ana@example.com', 'code' => $code])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code' => 'El código venció o no existe. Solicita uno nuevo.']);
    }

    public function test_a_new_code_invalidates_the_previous_one(): void
    {
        $first = $this->sendCode();
        $this->travel(2)->minutes();
        Mail::fake();
        $second = $this->sendCode();

        if ($first !== $second) {
            $this->postJson('/api/v1/auth/email/verify-code', ['email' => 'ana@example.com', 'code' => $first])
                ->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/email/verify-code', ['email' => 'ana@example.com', 'code' => $second])
            ->assertOk();
    }

    public function test_mail_failure_returns_a_generic_error_without_smtp_details(): void
    {
        Mail::shouldReceive('to')->andThrow(
            new TransportException('Failed to authenticate on SMTP server with username "secreto@uisrael.edu.ec"')
        );

        $this->postJson('/api/v1/auth/email/send-code', ['email' => 'ana@example.com'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'No pudimos enviar el correo con el código. Inténtalo en unos minutos.')
            ->assertDontSee('secreto@uisrael.edu.ec')
            ->assertJsonMissingPath('exception');

        // El código que no se pudo entregar no queda vigente.
        $this->assertSame(0, EmailVerificationCode::count());
    }
}
