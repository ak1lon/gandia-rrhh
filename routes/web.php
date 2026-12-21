<?php

use App\Http\Controllers\PushNotificationController;
use App\Http\Controllers\ReciboSueldoController;
use App\Http\Controllers\RrhhModuleController;
use App\Http\Controllers\SignatureResetController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    return back()->withErrors([
        'email' => 'Las credenciales proporcionadas no coinciden.',
    ])->onlyInput('email');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->name('logout');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/rrhh/firma-clave/resets', [SignatureResetController::class, 'index'])
        ->name('rrhh.signature-resets.index');
    Route::post('/rrhh/firma-clave/resets/{resetRequest}/aprobar', [SignatureResetController::class, 'approve'])
        ->whereNumber('resetRequest')
        ->name('rrhh.signature-resets.approve');
    Route::post('/rrhh/firma-clave/resets/{resetRequest}/rechazar', [SignatureResetController::class, 'reject'])
        ->whereNumber('resetRequest')
        ->name('rrhh.signature-resets.reject');
    Route::get('/cola-revision', [PushNotificationController::class, 'index'])->name('cola-revision.index');
    Route::post('/cola-revision', [PushNotificationController::class, 'store'])->name('cola-revision.store');
    Route::get('/cola-revision/{notification}/detalle', [PushNotificationController::class, 'details'])
        ->whereNumber('notification')
        ->name('cola-revision.details');
    Route::get('/cola-revision/motivos/{motivo}/ultima', [PushNotificationController::class, 'latestByMotivo'])
        ->whereNumber('motivo')
        ->name('cola-revision.motivo-latest');
    Route::post('/cola-revision/plantillas', [PushNotificationController::class, 'storeTemplate'])
        ->name('cola-revision.templates.store');
    Route::get('/cola-revision/preestablecidas', [PushNotificationController::class, 'templates'])
        ->name('cola-revision.templates.index');
    Route::delete('/cola-revision/plantillas/{template}', [PushNotificationController::class, 'destroyTemplate'])
        ->whereNumber('template')
        ->name('cola-revision.templates.destroy');
    Route::post('/cola-revision/grupos-externos', [PushNotificationController::class, 'storeExternalGroup'])
        ->name('cola-revision.external-groups.store');
    Route::post('/cola-revision/grupos-externos/{grupo}/receptores', [PushNotificationController::class, 'addExternalGroupRecipients'])
        ->whereNumber('grupo')
        ->name('cola-revision.external-groups.recipients');
    Route::post('/cola-revision/listas-lideres', [PushNotificationController::class, 'storeLeaderList'])
        ->name('cola-revision.leader-lists.store');
    Route::get('/cola-revision/plantillas/{template}', [PushNotificationController::class, 'showTemplate'])
        ->whereNumber('template')
        ->name('cola-revision.templates.show');
    Route::patch('/cola-revision/{notification}/cancelar', [PushNotificationController::class, 'cancel'])
        ->whereNumber('notification')
        ->name('cola-revision.cancel');
    Route::patch('/cola-revision/{notification}/anular', [PushNotificationController::class, 'annul'])
        ->whereNumber('notification')
        ->name('cola-revision.annul');
    Route::delete('/cola-revision/{notification}', [PushNotificationController::class, 'destroy'])
        ->whereNumber('notification')
        ->name('cola-revision.destroy');
    Route::post('/cola-revision/{notification}/enviar-ahora', [PushNotificationController::class, 'sendNow'])
        ->whereNumber('notification')
        ->name('cola-revision.send-now');
    Route::patch('/cola-revision/{notification}/reprogramar', [PushNotificationController::class, 'reschedule'])
        ->whereNumber('notification')
        ->name('cola-revision.reschedule');

    Route::prefix('rrhh')->name('rrhh.')->group(function () {
        Route::get('/', [RrhhModuleController::class, 'escritorio'])->name('escritorio');
        Route::get('/recibos', [ReciboSueldoController::class, 'index'])->name('recibos');
        Route::post('/recibos', [ReciboSueldoController::class, 'store'])->name('recibos.store');
        Route::get('/gerencia', [RrhhModuleController::class, 'gerencia'])->name('gerencia');
        Route::get('/legajo-digital', [RrhhModuleController::class, 'legajoMenu'])->name('legajo.menu');
        Route::get('/legajo-digital/consulta', [RrhhModuleController::class, 'legajoConsulta'])->name('legajo.consulta');
        Route::get('/observaciones', [RrhhModuleController::class, 'observaciones'])->name('observaciones');
        Route::get('/situacion-familiar', [RrhhModuleController::class, 'situacionFamiliar'])->name('situacion-familiar');
        Route::get('/postulaciones/tablero', [RrhhModuleController::class, 'postulacionesTablero'])->name('postulaciones.tablero');
        Route::get('/postulaciones/{tipo}', [RrhhModuleController::class, 'postulacionesListado'])
            ->whereIn('tipo', ['consolidados', 'valorados'])
            ->name('postulaciones.listado');
    });

});

Route::get('/firma-clave/reset/{token}', [SignatureResetController::class, 'resetForm'])
    ->name('signature-resets.reset-form');
Route::post('/firma-clave/reset/{token}', [SignatureResetController::class, 'reset'])
    ->name('signature-resets.reset');
