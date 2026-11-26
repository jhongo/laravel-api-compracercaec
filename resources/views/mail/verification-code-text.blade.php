@if ($isPasswordReset)
Tu código para restablecer la contraseña de {{ config('app.name') }} es {{ $code }}.

Vence en {{ $minutes }} minutos. Si no pediste cambiar tu contraseña, ignora este correo: tu cuenta sigue segura.
@else
Tu código de {{ config('app.name') }} es {{ $code }}.

Vence en {{ $minutes }} minutos. Si no fuiste tú, ignora este correo.
@endif
