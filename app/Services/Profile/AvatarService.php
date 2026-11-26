<?php

namespace App\Services\Profile;

use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Fotos de perfil. Se guardan en el disco privado (no en /storage público) y se sirven
 * por una URL firmada. Cada foto se vuelve a codificar como JPEG: así se descartan los
 * metadatos (p. ej. la ubicación GPS de la cámara) y cualquier contenido que no sea imagen.
 */
class AvatarService
{
    public const MAX_SIDE = 512;

    private const DISK = 'local';

    public function store(User $user, UploadedFile $file): void
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw ValidationException::withMessages(['avatar' => 'No pudimos leer la imagen. Prueba con otra foto.']);
        }

        $jpeg = $this->encode($source);
        $path = "avatars/{$user->id}-".Str::random(20).'.jpg';
        Storage::disk(self::DISK)->put($path, $jpeg);

        $previous = $user->avatar_path;
        $user->forceFill(['avatar_path' => $path, 'avatar_updated_at' => now()])->save();

        if ($previous !== null) {
            Storage::disk(self::DISK)->delete($previous);
        }
    }

    public function delete(User $user): void
    {
        if ($user->avatar_path !== null) {
            Storage::disk(self::DISK)->delete($user->avatar_path);
        }

        $user->forceFill(['avatar_path' => null, 'avatar_updated_at' => null])->save();
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    /** Reduce el lado mayor a MAX_SIDE (sin agrandar) y devuelve los bytes JPEG. */
    private function encode(\GdImage $source): string
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $target = imagecreatetruecolor($newWidth, $newHeight);
        // Fondo blanco para PNG con transparencia (JPEG no la admite).
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($target, null, 85);

        return (string) ob_get_clean();
    }
}
