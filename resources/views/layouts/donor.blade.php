<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | AmanahFund</title>
    @stack('head')
    <style>[x-cloak] { display: none !important; }</style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
<x-dark-mode />
</head>
<body class="bg-[#f6f8f7] text-slate-800 antialiased" style="font-family:'DM Sans',sans-serif;"
      x-data="{ sidebarOpen: false }">

    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

    {{-- Fixed sidebar: only the menu scrolls, so Logout is always visible. --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white
                  transition-transform duration-200 lg:!translate-x-0">

        <div class="flex h-20 shrink-0 items-center border-b border-slate-200 px-6">
            <x-brand :subtitle="auth()->user()->role === 'Donor' ? 'Donor Portal' : auth()->user()->role" />
        </div>

        <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto p-4">
            <p class="px-3 pb-2 pt-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Main Menu</p>
            @foreach (array_filter([
                ['Dashboard', route('dashboard'), 'dashboard', 'M3 11l9-8 9 8v10h-6v-6H9v6H3z', true],
                ['My Donations', route('donor.my-donations'), 'donor.my-donations|donor.donation-details', 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6', auth()->user()->role === 'Donor'],
                ['Donation Proof', route('donor.view-proofs'), 'donor.view-proofs', 'M4 7h4l2-3h4l2 3h4v13H4zM12 17a4 4 0 100-8 4 4 0 000 8z', auth()->user()->role === 'Donor'],
                ['Explore Organizations', route('donor.home') . '#organizations', 'donor.home', 'M3 21h18M5 21V8l7-5 7 5v13M10 21v-6h4v6', true],
            ], fn ($item) => $item[4]) as [$label, $url, $pattern, $icon])
                @php($active = request()->routeIs(...explode('|', $pattern)))
                <a href="{{ $url }}" @if ($active) aria-current="page" @endif
                   class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium
                          {{ $active ? 'bg-teal-50 text-teal-800' : 'text-slate-600 hover:bg-slate-50' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-slate-200 p-4">
            <a href="{{ route('profile.edit') }}"
               class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium
                      {{ request()->routeIs('profile.edit') ? 'bg-teal-50 text-teal-800' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" viewBox="0 0 24 24">
                    <circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0114 0"/></svg>
                My Profile
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-red-600 hover:bg-red-50">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 012 2v14a2 2 0 01-2 2h-6"/></svg>
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <div class="min-h-screen lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <button type="button" @click="sidebarOpen = true" aria-label="Open navigation"
                        class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <p class="text-sm font-semibold">@yield('title')</p>
            </div>
            <div class="flex items-center gap-3 text-sm font-semibold">
                <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-teal-100 text-teal-800">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            </div>
        </header>

        <main class="mx-auto max-w-6xl p-4 sm:p-6 lg:p-8">
            @if (session('success'))
                <div role="status" class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
