<?php

namespace App\Filament\Widgets;

use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Services\Auth\EmailVerificationService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Resumen del inicio del panel: cuántos se registran y en qué paso van. */
class RegistrationStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '10s';

    protected function getStats(): array
    {
        $users = User::query()->where('is_admin', false);
        $total = (clone $users)->count();
        $google = (clone $users)->whereNotNull('google_uid')->count();

        // Últimos 7 días, para la mini gráfica.
        $perDay = collect(range(6, 0))
            ->map(fn (int $daysAgo) => (clone $users)->whereDate('created_at', today()->subDays($daysAgo))->count())
            ->all();

        $inProgress = EmailVerificationCode::query()
            ->where('purpose', EmailVerificationCode::PURPOSE_REGISTER)
            ->whereNull('consumed_at')
            ->where(fn ($q) => $q
                ->whereNotNull('verified_at')
                ->orWhere(fn ($q) => $q->where('expires_at', '>', now())
                    ->where('attempts', '<', EmailVerificationService::MAX_ATTEMPTS)))
            ->where('created_at', '>=', now()->subDay())
            ->count();

        return [
            Stat::make('Usuarios registrados', $total)
                ->description(end($perDay).' hoy')
                ->descriptionIcon(Heroicon::OutlinedArrowTrendingUp)
                ->chart($perDay)
                ->color('primary'),
            Stat::make('Con Google', $google)
                ->description(($total - $google).' con correo y contraseña')
                ->icon(Heroicon::OutlinedUserCircle),
            Stat::make('Registros en curso', $inProgress)
                ->description('Pidieron código y aún no crean la cuenta')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color($inProgress > 0 ? 'warning' : 'gray'),
        ];
    }
}
