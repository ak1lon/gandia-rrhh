<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FcmTokenController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SignatureResetController;
use App\Http\Controllers\Api\V1\DocumentosController;
use App\Http\Controllers\Api\V1\MotivoController;
use App\Http\Controllers\Api\V1\RegistroController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/v1/auth/recover-access', [AuthController::class, 'recoverAccess'])
    ->middleware('throttle:6,1');

Route::prefix('v1/registro')->middleware('throttle:20,1')->group(function () {
    Route::post('/verificar', [RegistroController::class, 'verificar']);
    Route::post('/iniciar', [RegistroController::class, 'iniciar']);
    Route::get('/localidades', [RegistroController::class, 'localidades']);
    Route::put('/{registro}/datos-personales', [RegistroController::class, 'datosPersonales'])->whereNumber('registro');
    Route::post('/{registro}/verificar-dni', [RegistroController::class, 'verificarDocumento'])->whereNumber('registro');
    Route::post('/{registro}/dni', [RegistroController::class, 'verificarDocumento'])->whereNumber('registro');
    Route::get('/{registro}/dni/estado', [RegistroController::class, 'estadoDni'])->whereNumber('registro');
    Route::post('/{registro}/biometria', [RegistroController::class, 'biometria'])->whereNumber('registro');
    Route::post('/{registro}/confirmar', [RegistroController::class, 'confirmar'])->whereNumber('registro');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/fcm-token', [FcmTokenController::class, 'store']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('/notifications/{notification}/tracking', [NotificationController::class, 'track'])
        ->whereNumber('notification')
        ->middleware('throttle:120,1');
    Route::put('/user/profile', [ProfileController::class, 'update']);
    Route::put('/user/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:10,1');
    Route::post('/user/rubrica', [ProfileController::class, 'updateRubrica']);
    Route::get('/user/rubrica', [ProfileController::class, 'showRubrica']);
    Route::post('/user/foto-perfil', [ProfileController::class, 'updateFotoPerfil']);
    Route::get('/user/foto-perfil', [ProfileController::class, 'showFotoPerfil']);
    Route::get('/user', [ProfileController::class, 'show']);
    Route::post('/v1/firma-clave/reset-solicitudes', [SignatureResetController::class, 'store']);
});

Route::prefix('v1/documentos')->middleware(['auth:sanctum', 'throttle:20,1'])->group(function () {
    Route::get('/', [DocumentosController::class, 'index']);
    Route::get('/{documento}/archivo', [DocumentosController::class, 'archivo'])
        ->whereNumber('documento')
        ->name('api.v1.documentos.archivo');
    Route::post('/{documento}/firma', [DocumentosController::class, 'firmar'])->whereNumber('documento');
});

Route::get('/v1/motivos', [MotivoController::class, 'index'])->middleware('throttle:60,1');
