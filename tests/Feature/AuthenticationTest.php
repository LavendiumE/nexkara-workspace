<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_pages_redirect_guests_and_guest_pages_redirect_authenticated_users(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/keuangan')->assertRedirect(route('login'));
        $this->get('/register')->assertOk();

        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/login')->assertRedirect(route('dashboard'));
        $this->get('/register')->assertRedirect(route('dashboard'));
        $this->get('/')->assertOk();
    }

    public function test_login_checks_credentials_and_regenerates_the_session(): void
    {
        $ownerPassword = Str::password(32);
        $user = User::factory()->create([
            'email' => 'owner@nexkara.test',
            'password' => $ownerPassword,
        ]);
        $this->get('/login')->assertOk();
        $previousSessionId = session()->getId();

        Livewire::test(Login::class)
            ->set('email', ' OWNER@nexkara.test ')
            ->set('password', $ownerPassword)
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($previousSessionId, session()->getId());

        Livewire::test(Login::class)
            ->set('email', 'owner@nexkara.test')
            ->set('password', Str::password(32))
            ->call('authenticate')
            ->assertHasErrors(['email']);
    }

    public function test_logout_invalidates_authentication_and_guest_navigation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $previousSessionId = session()->getId();

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNotSame($previousSessionId, session()->getId());
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_invitation_code_creates_two_hashed_accounts_and_closes_registration(): void
    {
        $inviteCode = Str::password(48);
        $ownerPassword = Str::password(32);
        $partnerPassword = Str::password(32);
        config(['registration.invite_code' => $inviteCode]);
        $this->get('/register')->assertOk();

        Livewire::test(Register::class)
            ->set('name', 'Pemilik NEXKARA')
            ->set('email', 'OWNER@NEXKARA.TEST')
            ->set('inviteCode', $inviteCode)
            ->set('password', $ownerPassword)
            ->set('password_confirmation', $ownerPassword)
            ->call('register')
            ->assertRedirect(route('dashboard'));

        $owner = User::query()->where('email', 'owner@nexkara.test')->firstOrFail();
        $this->assertAuthenticatedAs($owner);
        $this->assertNotSame($ownerPassword, $owner->password);
        $this->assertTrue(Hash::check($ownerPassword, $owner->password));

        $this->post('/logout')->assertRedirect(route('login'));
        $this->get('/register')->assertOk();

        Livewire::test(Register::class)
            ->set('name', 'Partner NEXKARA')
            ->set('email', 'partner@nexkara.test')
            ->set('inviteCode', $inviteCode)
            ->set('password', $partnerPassword)
            ->set('password_confirmation', $partnerPassword)
            ->call('register')
            ->assertRedirect(route('dashboard'));

        $partner = User::query()->where('email', 'partner@nexkara.test')->firstOrFail();
        $this->assertAuthenticatedAs($partner);
        $this->assertTrue(Hash::check($partnerPassword, $partner->password));

        $this->post('/logout')->assertRedirect(route('login'));
        $this->get('/register')->assertOk();

        Livewire::test(Register::class)
            ->call('register')
            ->assertHasErrors(['inviteCode']);

        $this->assertDatabaseCount('users', 2);

        Livewire::test(Login::class)
            ->set('email', 'owner@nexkara.test')
            ->set('password', $ownerPassword)
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);

        $this->post('/logout');

        Livewire::test(Login::class)
            ->set('email', 'partner@nexkara.test')
            ->set('password', $partnerPassword)
            ->call('authenticate')
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($partner);
    }

    public function test_registration_rejects_missing_or_invalid_invitation_codes(): void
    {
        $password = Str::password(32);
        config(['registration.invite_code' => null]);

        Livewire::test(Register::class)
            ->set('name', 'Unknown User')
            ->set('email', 'unknown@nexkara.test')
            ->set('inviteCode', 'not-configured')
            ->set('password', $password)
            ->set('password_confirmation', $password)
            ->call('register')
            ->assertHasErrors(['inviteCode']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_sidebar_uses_the_public_logo_and_keeps_settings_disabled(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/')
            ->assertOk()
            ->assertSee('logo.png')
            ->assertSee('Segera Hadir')
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee('href="#"', false);

        $this->assertFileExists(public_path('logo.png'));
    }
}
