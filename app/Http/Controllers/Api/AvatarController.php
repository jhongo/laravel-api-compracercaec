<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Profile\AvatarService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AvatarController extends Controller
{
    public function __construct(private readonly AvatarService $avatars) {}

    /** Sube o reemplaza la foto de perfil. */
    public function store(Request $request): UserResource
    {
        $request->validate([
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=8000,max_height=8000'],
        ], [
            'avatar.required' => 'Elige una foto.',
            'avatar.image' => 'El archivo debe ser una foto.',
            'avatar.mimes' => 'La foto debe ser JPG, PNG o WebP.',
            'avatar.max' => 'La foto pesa demasiado (máximo 8 MB).',
            'avatar.dimensions' => 'La foto es demasiado grande.',
        ]);

        $this->avatars->store($request->user(), $request->file('avatar'));

        return new UserResource($request->user()->refresh());
    }

    public function destroy(Request $request): UserResource
    {
        $this->avatars->delete($request->user());

        return new UserResource($request->user()->refresh());
    }

    /**
     * Sirve la foto. La ruta va firmada (la URL la entrega /me), así la app y el panel
     * pueden mostrarla como una imagen normal sin enviar el token.
     */
    public function show(User $user): Response
    {
        $disk = AvatarService::disk();
        abort_if($user->avatar_path === null || ! $disk->exists($user->avatar_path), 404);

        return $disk->response($user->avatar_path, null, [
            'Content-Type' => 'image/jpeg',
            // La URL cambia con cada foto nueva (?v=), así que se puede guardar en caché.
            'Cache-Control' => 'private, max-age=604800, immutable',
        ]);
    }
}
