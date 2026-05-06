<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Auth\Login;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;

class LoginCustom extends Login
{
    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->schema([
                        $this->getLoginFormComponent(),
                        $this->getPasswordFormComponent(),
                        $this->getRememberFormComponent(),
                    ])
                    ->statePath('data'),
            ),
        ];
    }

    protected function getLoginFormComponent(): Component
    {
        return TextInput::make('login')
            ->label(__('Email / Nama'))
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        // Tidak dipakai langsung, autentikasi manual
        return [
            'login' => $data['login'],
            'password' => $data['password'],
        ];
    }

    public function authenticate(): ?LoginResponse
    {
        $data = $this->form->getState();

        // HIlangkan spasi di awal & akhir
        $loginValue = trim($data['login']);
        $password = trim($data['password']);

        // ===== DETEKSI LOGIN =====
        if (filter_var($loginValue, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', $loginValue)->first();
            $field = 'email';
        } else {
            $user = User::where('name', $loginValue)->first();
            $field = 'name';
        }

        // ===== USER TIDAK DITEMUKAN =====
        if (! $user) {
            throw ValidationException::withMessages([
                'data.login' => match ($field) {
                    'email' => 'Email tidak ditemukan.',
                    'name' => 'Nama tidak ditemukan.',
                    default => 'Data tidak ditemukan.',
                },
            ]);
        }

        // ===== PASSWORD SALAH =====
        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'data.password' => 'Kata sandi salah.',
            ]);
        }

        // ===== LOGIN BERHASIL (FILAMENT AUTH) =====
        Filament::auth()->login(
            $user,
            $data['remember'] ?? false
        );

        return app(LoginResponse::class);
    }
}
