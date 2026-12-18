<section class="auth-card">
    <div class="mb-7 flex items-center gap-3">
        <img src="{{ asset('logo.png') }}" alt="Logo NEXKARA" class="h-12 w-12 shrink-0 object-contain">
        <div><p class="text-sm font-extrabold tracking-[0.14em] text-slate-900">NEXKARA</p><p class="mt-0.5 text-[11px] font-medium tracking-wide text-slate-400">WORKSPACE</p></div>
    </div>
    <p class="eyebrow">AKSES KHUSUS UNDANGAN</p>
    <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Buat akun internal</h1>
    <p class="mt-2 text-sm text-slate-500">Registrasi hanya untuk dua pengguna awal yang memiliki kode undangan.</p>

    @if (! $registrationOpen)
        <div role="status" class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Registrasi belum dibuka atau dua akun internal sudah dibuat. Hubungi pemilik bisnis.</div>
    @else
        <form wire:submit="register" class="mt-7 space-y-4">
            <label class="auth-label">Nama<input type="text" wire:model="name" autocomplete="name" required maxlength="255" class="auth-input mt-1.5" placeholder="Nama lengkap">@error('name')<span class="field-error">{{ $message }}</span>@enderror</label>
            <label class="auth-label">Email<input type="email" wire:model="email" autocomplete="email" required maxlength="255" class="auth-input mt-1.5" placeholder="nama@email.com">@error('email')<span class="field-error">{{ $message }}</span>@enderror</label>
            <label class="auth-label">Kode undangan<input type="password" wire:model="inviteCode" autocomplete="off" required class="auth-input mt-1.5" placeholder="Masukkan kode undangan">@error('inviteCode')<span class="field-error">{{ $message }}</span>@enderror</label>
            <label class="auth-label">Password <span class="font-normal text-slate-400">(minimal 12 karakter)</span><input type="password" wire:model="password" autocomplete="new-password" required minlength="12" class="auth-input mt-1.5" placeholder="Buat password kuat">@error('password')<span class="field-error">{{ $message }}</span>@enderror</label>
            <label class="auth-label">Ulangi password<input type="password" wire:model="password_confirmation" autocomplete="new-password" required minlength="12" class="auth-input mt-1.5" placeholder="Ulangi password">@error('password_confirmation')<span class="field-error">{{ $message }}</span>@enderror</label>
            <button type="submit" wire:loading.attr="disabled" class="primary-button w-full"><span wire:loading.remove wire:target="register">Buat akun</span><span wire:loading wire:target="register">Membuat akun…</span></button>
        </form>
    @endif

    <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-500">Sudah memiliki akun? <a href="{{ route('login') }}" class="font-semibold text-blue-700 hover:text-blue-800">Masuk</a></p>
</section>
