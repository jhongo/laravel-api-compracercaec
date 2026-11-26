<x-mail::message>
@if ($isPasswordReset)
# Restablece tu contraseña

Recibimos una solicitud para cambiar la contraseña de tu cuenta. Usa este código en la app:
@else
# Valida tu correo

Usa este código en la app para continuar con tu registro:
@endif

<x-mail::panel>
<span style="font-size: 28px; font-weight: 700; letter-spacing: 6px;">{{ $code }}</span>
</x-mail::panel>

@if ($isPasswordReset)
Vence en {{ $minutes }} minutos. Si no pediste cambiar tu contraseña, ignora este correo: tu cuenta sigue segura.
@else
Vence en {{ $minutes }} minutos. Si no fuiste tú, ignora este correo.
@endif

{{ config('app.name') }}
</x-mail::message>
