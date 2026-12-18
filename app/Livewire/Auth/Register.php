<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Symfony\Component\HttpFoundation\RedirectResponse;

class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $inviteCode = '';

    public function register(): ?RedirectResponse
    {
        $providedInviteCode = $this->inviteCode;
        $this->inviteCode = '';

        if (User::query()->count() >= config('registration.max_users')) {
            $this->addError('inviteCode', 'Dua akun internal sudah dibuat. Registrasi baru ditutup.');

            return null;
        }

        $configuredInviteCode = config('registration.invite_code');

        if (! is_string($configuredInviteCode) || $configuredInviteCode === '') {
            $this->addError('inviteCode', 'Registrasi belum dibuka. Pemilik perlu mengisi NEXKARA_INVITE_CODE di file .env.');

            return null;
        }

        if ($providedInviteCode === '' || ! hash_equals($configuredInviteCode, $providedInviteCode)) {
            $this->addError('inviteCode', 'Kode undangan tidak valid.');

            return null;
        }

        $this->email = mb_strtolower(trim($this->email));

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            if (User::query()->count() >= config('registration.max_users')) {
                throw ValidationException::withMessages([
                    'inviteCode' => 'Dua akun internal sudah dibuat. Registrasi baru ditutup.',
                ]);
            }

            return User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
        }, 5);

        Auth::login($user);
        session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function render(): View
    {
        return view('livewire.auth.register', [
            'registrationOpen' => User::query()->count() < config('registration.max_users')
                && is_string(config('registration.invite_code'))
                && config('registration.invite_code') !== '',
        ])->layout('layouts.guest', ['title' => 'Buat akun']);
    }
}
