<?php

namespace App\Filament\Pages\Auth;

use App\Filament\Resources\ClientResource;
use App\Models\Client;
use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Hash;

class Login extends BaseLogin
{
    public function mount(): void
    {
        if (Filament::auth()->check()) {
            $user = Filament::auth()->user();

            if ($user instanceof User && $user->isClientOwner()) {
                Filament::auth()->logout();
                session()->invalidate();
                session()->regenerateToken();
            } elseif ($user instanceof FilamentUser && $user->canAccessPanel(Filament::getCurrentPanel())) {
                static::forgetForbiddenIntendedUrl($user);
                redirect()->intended(Filament::getUrl());

                return;
            } else {
                session()->forget('url.intended');
            }
        }

        $this->form->fill();
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(__('panel.auth.login_identifier'))
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();
            return null;
        }

        $data = $this->form->getState();
        $user = User::findByIdentifier($data['email'] ?? '');

        if (! $user || ! Hash::check($data['password'] ?? '', $user->password)) {
            $this->throwFailureValidationException();
        }

        if ($user->isClientOwner()) {
            Filament::auth()->logout();
            session()->invalidate();
            session()->regenerateToken();
            session([
                'client_download_once' => true,
                'url.intended' => route('client.download'),
            ]);

            return app(LoginResponse::class);
        }

        Filament::auth()->login($user, (bool) ($data['remember'] ?? false));

        if (
            $user instanceof FilamentUser
            && ! $user->canAccessPanel(Filament::getCurrentPanel())
        ) {
            Filament::auth()->logout();

            $ownedClient = $user->ownedClient;
            $isInactiveClientUser = in_array($user->role, [User::ROLE_DISTRIBUIDOR], true)
                && (! $ownedClient || ! $ownedClient->is_active);

            if ($isInactiveClientUser) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'data.email' => __('panel.auth.inactive_user'),
                ]);
            }

            $this->throwFailureValidationException();
        }

        session()->regenerate();
        static::forgetForbiddenIntendedUrl($user);

        return app(LoginResponse::class);
    }

    /**
     * Si el navegador guardó la ficha de un cliente que esta cuenta no puede abrir,
     * el login no debe devolver ahí: esa pantalla responde 403.
     */
    public static function forgetForbiddenIntendedUrl(?User $user): void
    {
        $intended = session('url.intended');

        if (! is_string($intended) || ! $user) {
            return;
        }

        $path = parse_url($intended, PHP_URL_PATH) ?? '';

        if (! preg_match('#/admin/clients/([0-9a-f-]{36})#i', $path, $matches)) {
            return;
        }

        $client = Client::query()->find($matches[1]);

        if ($client && ClientResource::canView($client)) {
            return;
        }

        session()->forget('url.intended');
    }
}
