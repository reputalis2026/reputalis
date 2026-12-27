<?php

use App\Http\Controllers\PulseController;
use App\Http\Controllers\PulsePushController;
use App\Http\Controllers\PulseScreenController;
use App\Http\Controllers\SurveyController;
use App\Models\User;
use App\Support\PanelLocale;
use Filament\Facades\Filament;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', function () {
    return view('landing');
});

Route::get('/descargar', function (Request $request) {
    $user = $request->user();

    if ($user?->isSuperAdmin() || $user?->isDistributor()) {
        return redirect()->to(\App\Filament\Resources\ClientResource::getUrl('index'));
    }

    if ($user?->isClientOwner()) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    if ($request->session()->pull('client_download_once') !== true) {
        return redirect('/login');
    }

    return response(view('client-download'))
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
})->middleware(['web', 'pulse.nocache'])->name('client.download');

$pulseInstallAssets = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    ValidateCsrfToken::class,
];
Route::get('/pulse/manifest.webmanifest', [PulseController::class, 'appManifest'])->name('pulse.app.manifest')->withoutMiddleware($pulseInstallAssets);
Route::get('/pulse/sw', [PulseController::class, 'appServiceWorker'])->name('pulse.app.sw')->withoutMiddleware($pulseInstallAssets);
Route::get('/pulse', [PulseController::class, 'login'])->name('pulse.login')->middleware('pulse.nocache');
Route::post('/pulse/login', [PulseController::class, 'authenticate'])->name('pulse.authenticate')->middleware('web');
Route::get('/pulse/salir', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/pulse');
})->name('pulse.logout')->middleware(['web', 'pulse.nocache']);
Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/pulse');
})->name('logout')->middleware('web');

Route::middleware(['auth', 'pulse.nocache'])->group(function () {
    Route::post('/pulse/avisos', [PulsePushController::class, 'store'])->name('pulse.avisos');
    Route::delete('/pulse/avisos', [PulsePushController::class, 'destroy'])->name('pulse.avisos.baja');
    Route::get('/api/pulse/{client_code}', [PulseController::class, 'metrics'])->name('api.pulse');
    Route::get('/pulse/{client_code}/sw.js', [PulseController::class, 'sw'])->name('pulse.sw');
    Route::get('/pulse/{client_code}/manifest.json', [PulseController::class, 'manifest'])->name('pulse.manifest');
    Route::get('/pulse/{client_code}', [PulseScreenController::class, 'entry'])->name('pulse.dashboard');
    Route::get('/pulse/{client_code}/inicio', [PulseScreenController::class, 'home'])->name('pulse.home');
    Route::get('/pulse/{client_code}/interna', [PulseScreenController::class, 'interna'])->name('pulse.interna');
    Route::get('/pulse/{client_code}/externa', [PulseScreenController::class, 'externa'])->name('pulse.externa');
    Route::get('/pulse/{client_code}/sector/lista', [PulseScreenController::class, 'sectorLista'])->name('pulse.sector.lista');
    Route::get('/pulse/{client_code}/sector', [PulseScreenController::class, 'sector'])->name('pulse.sector');
    Route::get('/pulse/{client_code}/equipo/{employee}', [PulseScreenController::class, 'empleado'])->name('pulse.empleado');
    Route::get('/pulse/{client_code}/equipo', [PulseScreenController::class, 'equipo'])->name('pulse.equipo');
    Route::get('/pulse/{client_code}/mejoras/{option}', [PulseScreenController::class, 'mejora'])->name('pulse.mejora');
    Route::get('/pulse/{client_code}/mejoras', [PulseScreenController::class, 'mejoras'])->name('pulse.mejoras');
    Route::get('/pulse/{client_code}/alertas', [PulseScreenController::class, 'alertas'])->name('pulse.alertas');
    Route::post('/pulse/{client_code}/alertas/{alert}/leida', [PulseScreenController::class, 'readAlert'])->name('pulse.alertas.leida');
    Route::post('/pulse/{client_code}/alertas/encuesta/{survey}/leida', [PulseScreenController::class, 'readSurveyAlert'])->name('pulse.alertas.encuesta');
    Route::get('/pulse/{client_code}/notificaciones', [PulseScreenController::class, 'notificaciones'])->name('pulse.notificaciones');
    Route::post('/pulse/{client_code}/notificaciones/leidas', [PulseScreenController::class, 'readNotifications'])->name('pulse.notificaciones.leidas');
    Route::get('/pulse/{client_code}/soporte', [PulseScreenController::class, 'soporte'])->name('pulse.soporte');

    Route::middleware('pulse.preview')->group(function () {
        Route::get('/pulse-vista/{client_code}', [PulseScreenController::class, 'home'])->name('pulse.preview.home');
        Route::get('/pulse-vista/{client_code}/inicio', [PulseScreenController::class, 'home'])->name('pulse.preview.inicio');
        Route::get('/pulse-vista/{client_code}/interna', [PulseScreenController::class, 'interna'])->name('pulse.preview.interna');
        Route::get('/pulse-vista/{client_code}/externa', [PulseScreenController::class, 'externa'])->name('pulse.preview.externa');
        Route::get('/pulse-vista/{client_code}/sector/lista', [PulseScreenController::class, 'sectorLista'])->name('pulse.preview.sector.lista');
        Route::get('/pulse-vista/{client_code}/sector', [PulseScreenController::class, 'sector'])->name('pulse.preview.sector');
        Route::get('/pulse-vista/{client_code}/equipo/{employee}', [PulseScreenController::class, 'empleado'])->name('pulse.preview.empleado');
        Route::get('/pulse-vista/{client_code}/equipo', [PulseScreenController::class, 'equipo'])->name('pulse.preview.equipo');
        Route::get('/pulse-vista/{client_code}/mejoras/{option}', [PulseScreenController::class, 'mejora'])->name('pulse.preview.mejora');
        Route::get('/pulse-vista/{client_code}/mejoras', [PulseScreenController::class, 'mejoras'])->name('pulse.preview.mejoras');
        Route::get('/pulse-vista/{client_code}/alertas', [PulseScreenController::class, 'alertas'])->name('pulse.preview.alertas');
        Route::post('/pulse-vista/{client_code}/alertas/{alert}/leida', [PulseScreenController::class, 'readAlert'])->name('pulse.preview.alertas.leida');
        Route::post('/pulse-vista/{client_code}/alertas/encuesta/{survey}/leida', [PulseScreenController::class, 'readSurveyAlert'])->name('pulse.preview.alertas.encuesta');
        Route::get('/pulse-vista/{client_code}/notificaciones', [PulseScreenController::class, 'notificaciones'])->name('pulse.preview.notificaciones');
        Route::post('/pulse-vista/{client_code}/notificaciones/leidas', [PulseScreenController::class, 'readNotifications'])->name('pulse.preview.notificaciones.leidas');
        Route::get('/pulse-vista/{client_code}/soporte', [PulseScreenController::class, 'soporte'])->name('pulse.preview.soporte');
    });
});

Route::get('/survey', [SurveyController::class, 'show'])->name('survey');
// Encuesta vía NFC: resolución por token
Route::get('/survey/nfc/{token}', [SurveyController::class, 'showNfc'])->name('survey.nfc');
Route::get('/survey/{client_code}/sw.js', [SurveyController::class, 'sw'])->name('survey.sw');
Route::get('/survey/{client_code}', [SurveyController::class, 'show'])->name('survey.client');
Route::get('/manifest/{client_code}.json', [SurveyController::class, 'manifest'])->name('survey.manifest');

Route::get('/admin/language/{locale}', function (Request $request, string $locale) {
    abort_unless(array_key_exists($locale, PanelLocale::supported()), 404);

    $request->session()->put(PanelLocale::SESSION_KEY, $locale);
    app()->setLocale($locale);

    return redirect()->back(fallback: url('/admin'));
})->middleware(['web', 'auth'])->name('panel.language.switch');

/*
 * Ruta POST para el login del panel Filament.
 * El formulario de Filament usa method="post"; si el envío no es interceptado por
 * Livewire (p. ej. sin JS), el navegador hace POST aquí. Esta ruta evita
 * "Method Not Allowed" y procesa el login.
 */
Route::get('/login', \App\Filament\Pages\Auth\Login::class)
    ->middleware([
        'panel:admin',
        \App\Http\SetPanelLocale::class,
        \Filament\Http\Middleware\AuthenticateSession::class,
        \Filament\Http\Middleware\DisableBladeIconComponents::class,
        \Filament\Http\Middleware\DispatchServingFilamentEvent::class,
    ])
    ->name('login');

$submitPanelLogin = function (Request $request) {
    // Filament envía el formulario con statePath 'data' → data[email], data[password], data[remember]
    $email = $request->input('data.email') ?? $request->input('email');
    $password = $request->input('data.password') ?? $request->input('password');
    $remember = $request->boolean('data.remember') || $request->boolean('remember');

    $validated = validator([
        'email' => $email,
        'password' => $password,
    ], [
        'email' => ['required', 'string', 'max:255'],
        'password' => ['required', 'string'],
    ], [
        'email.required' => __('panel.auth.validation.identifier_required'),
        'password.required' => __('panel.auth.validation.password_required'),
    ])->validate();

    $emailKey = strtolower(trim((string) $validated['email']));
    $rateKey = 'filament_admin_login:' . $request->ip() . ':' . $emailKey;
    $maxAttempts = 5;
    $decaySeconds = 60;

    if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
        return redirect('/login')
            ->withInput($request->only('email', 'data'))
            ->withErrors(['email' => __('filament-panels::pages/auth/login.messages.failed')]);
    }

    $user = User::findByIdentifier($validated['email']);
    if (! $user || ! Hash::check($validated['password'], $user->password)) {
        RateLimiter::hit($rateKey, $decaySeconds);
        return redirect('/login')
            ->withInput($request->only('email', 'data'))
            ->withErrors(['email' => __('filament-panels::pages/auth/login.messages.failed')]);
    }

    if ($user->isClientOwner()) {
        RateLimiter::clear($rateKey);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('client_download_once', true);
        $request->session()->save();

        return redirect()->route('client.download');
    }

    if (! $user->canAccessPanel(Filament::getPanel('admin'))) {
        RateLimiter::hit($rateKey, $decaySeconds);

        $ownedClient = $user->ownedClient;
        $isInactiveDistributor = $user->role === User::ROLE_DISTRIBUIDOR
            && (! $ownedClient || ! $ownedClient->is_active);

        $errorMessage = $isInactiveDistributor
            ? __('panel.auth.inactive_user')
            : __('filament-panels::pages/auth/login.messages.failed');

        return redirect('/login')
            ->withInput($request->only('email', 'data'))
            ->withErrors(['email' => $errorMessage]);
    }

    RateLimiter::clear($rateKey);
    Auth::guard('web')->login($user, $remember);
    $request->session()->regenerate();
    \App\Filament\Pages\Auth\Login::forgetForbiddenIntendedUrl($user);
    $request->session()->save();

    return redirect()->intended('/admin');
};

Route::post('/login', $submitPanelLogin)->middleware(['web'])->name('login.post');
Route::post('/admin/login', $submitPanelLogin)->middleware(['web'])->name('filament.admin.auth.login.post');
