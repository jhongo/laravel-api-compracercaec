<?php

namespace App\Filament\Resources\EmailVerificationCodes\Pages;

use App\Filament\Resources\EmailVerificationCodes\EmailVerificationCodeResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListEmailVerificationCodes extends ListRecords
{
    protected static string $resource = EmailVerificationCodeResource::class;

    protected static ?string $title = 'Verificaciones de correo';

    public function getSubheading(): ?string
    {
        return 'Códigos enviados para validar el correo del registro o para recuperar la contraseña. Se guardan cifrados: el código solo se ve en el correo.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('mailpit')
                ->label('Abrir Mailpit')
                ->icon(Heroicon::OutlinedInbox)
                ->color('gray')
                ->url('http://localhost:8025', shouldOpenInNewTab: true)
                // Solo cuando los correos van a Mailpit (puerto 1025), no a un SMTP real.
                ->visible(fn (): bool => (int) config('mail.mailers.smtp.port') === 1025),
        ];
    }
}
