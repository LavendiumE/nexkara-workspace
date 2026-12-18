<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Symfony\Component\HttpFoundation\RedirectResponse;

class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public function authenticate(): ?RedirectResponse
    {
        $this->email = mb_strtolower(trim($this->email));

        $validated = $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['email' => $validated['email'], 'password' => $validated['password']])) {
            $this->addError('email', 'Email atau password tidak sesuai.');

            return null;
        }

        session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function render(): View
    {
        return view('livewire.auth.login', [
            'registrationOpen' => User::query()->count() < config('registration.max_users')
                && is_string(config('registration.invite_code'))
                && config('registration.invite_code') !== '',
        ])->layout('layouts.guest', ['title' => 'Masuk']);
    }
}
