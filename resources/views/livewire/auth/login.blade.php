<section class="auth-card">
    <div class="mb-7 flex items-center gap-3">
        <img src="{{ asset('logo.png') }}" alt="Logo NEXKARA" class="h-12 w-12 shrink-0 object-contain">
        <div><p class="text-sm font-extrabold tracking-[0.14em] text-slate-900">NEXKARA</p><p class="mt-0.5 text-[11px] font-medium tracking-wide text-slate-400">WORKSPACE</p></div>
    </div>
    <p class="eyebrow">RUANG KERJA INTERNAL</p>
    <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Selamat datang kembali</h1>
    <p class="mt-2 text-sm text-slate-500">Masuk untuk melanjutkan ke dashboard NEXKARA.</p>

    <form wire:submit="authenticate" class="mt-7 space-y-5">
        <label class="auth-label">Email<input type="email" wire:model="email" autocomplete="username" autofocus required class="auth-input mt-1.5" placeholder="nama@email.com">@error('email')<span class="field-error">{{ $message }}</span>@enderror</label>
        <label class="auth-label">Password<input type="password" wire:model="password" autocomplete="current-password" required class="auth-input mt-1.5" placeholder="Password">@error('password')<span class="field-error">{{ $message }}</span>@enderror</label>
        <button type="submit" wire:loading.attr="disabled" class="primary-button w-full"><span wire:loading.remove wire:target="authenticate">Masuk</span><span wire:loading wire:target="authenticate">Memeriksa…</span></button>
    </form>

    @if ($registrationOpen)
        <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-500">Memiliki kode undangan? <a href="{{ route('register') }}" class="font-semibold text-blue-700 hover:text-blue-800">Buat akun</a></p>
    @endif
</section>
