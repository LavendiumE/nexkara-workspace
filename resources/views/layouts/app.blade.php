<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Workspace' }} · NEXKARA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen lg:flex">
        <aside class="flex w-full flex-col border-b border-slate-200 bg-white lg:fixed lg:inset-y-0 lg:w-64 lg:border-b-0 lg:border-r">
            <a href="{{ route('dashboard') }}" class="flex h-[76px] items-center gap-3 border-b border-slate-100 px-6">
                <img src="{{ asset('logo.png') }}" alt="Logo NEXKARA" class="h-11 w-11 shrink-0 object-contain">
                <span><span class="block text-sm font-extrabold tracking-[0.14em] text-slate-900">NEXKARA</span><span class="mt-0.5 block text-[11px] font-medium tracking-wide text-slate-400">WORKSPACE</span></span>
            </a>
            <nav class="flex gap-2 overflow-x-auto p-4 lg:flex-col lg:gap-1">
                <a href="{{ route('dashboard') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('dashboard')])>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('transactions.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('transactions.*')])>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 14h3m-3 3h8"/></svg>
                    Keuangan
                </a>
                <span class="nav-link cursor-not-allowed text-slate-400" aria-disabled="true" title="Pengaturan tersedia pada pengembangan berikutnya">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.6.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.6-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.9l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.6-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.6.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8Z" transform="translate(-1 -1)"/></svg>
                    <span class="flex-1">Pengaturan</span><span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-slate-400">Segera Hadir</span>
                </span>
            </nav>
            <div class="mt-auto hidden border-t border-slate-100 p-5 lg:block">
                <p class="text-xs font-semibold text-slate-500">NEXKARA Workspace</p>
                <p class="mt-1 text-xs text-slate-400">Pencatatan keuangan bisnis</p>
            </div>
        </aside>

        <main class="min-w-0 flex-1 lg:ml-64">
            <header class="sticky top-0 z-20 flex h-[76px] items-center justify-between border-b border-slate-200/80 bg-white/90 px-5 backdrop-blur sm:px-8 lg:px-10">
                <div><p class="text-xs font-medium text-slate-400">NEXKARA <span class="px-1">/</span> <span class="text-slate-600">{{ $title ?? 'Workspace' }}</span></p><p class="mt-1 text-sm font-semibold text-slate-800">Ruang kerja internal</p></div>
                <div class="flex items-center gap-3"><span class="hidden text-sm font-medium text-slate-600 sm:inline">{{ auth()->user()->name }}</span><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Keluar</button></form></div>
            </header>
            <div class="mx-auto max-w-[1440px] p-5 sm:p-8 lg:p-10">{{ $slot }}</div>
        </main>
    </div>
    @livewireScripts
</body>
</html>
