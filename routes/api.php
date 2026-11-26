<?php

use App\Http\Controllers\Api\Auth\EmailCodeController;
use App\Http\Controllers\Api\Auth\GoogleLoginController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\AvatarController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('email/send-code', [EmailCodeController::class, 'send'])->middleware('throttle:email-code-send');
        Route::post('email/verify-code', [EmailCodeController::class, 'verify'])->middleware('throttle:email-code-verify');
        Route::post('password/send-code', [PasswordResetController::class, 'send'])->middleware('throttle:email-code-send');
        Route::post('password/verify-code', [PasswordResetController::class, 'verify'])->middleware('throttle:email-code-verify');
        Route::post('password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:login');
        Route::post('register', RegisterController::class)->middleware('throttle:login');
        Route::post('login', LoginController::class)->middleware('throttle:login');
        Route::post('google', GoogleLoginController::class)->middleware('throttle:login');
        Route::post('logout', LogoutController::class)->middleware('auth:sanctum');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [ProfileController::class, 'show']);
        Route::patch('me', [ProfileController::class, 'update']);
        Route::post('me/avatar', [AvatarController::class, 'store'])->middleware('throttle:10,1');
        Route::delete('me/avatar', [AvatarController::class, 'destroy']);
    });

    // Sin token: la firma de la URL (generada en UserResource) es el permiso.
    Route::get('avatars/{user}', [AvatarController::class, 'show'])
        ->name('avatars.show')
        ->middleware('signed:relative');
});
