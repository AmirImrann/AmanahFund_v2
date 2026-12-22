<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | AmanahFund</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
<x-dark-mode />
</head>
<body class="bg-[#f6f8f7] text-slate-800 antialiased" style="font-family:'DM Sans',sans-serif;">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <x-brand />
            <nav class="flex items-center gap-4 text-sm font-semibold">
                <a href="{{ route('donor.home') }}#organizations" class="hidden text-slate-600 hover:text-teal-800 sm:inline">Organizations</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg bg-[#087f68] px-4 py-2.5 text-white hover:bg-[#066b58]">My Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-red-600 hover:text-red-700">Logout</button>
            </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg bg-[#087f68] px-4 py-2.5 text-white hover:bg-[#066b58]">Sign In</a>
                @endauth
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        @if (session('success'))
            <p role="status" class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
        @endif
        @yield('content')
    </main>
</body>
</html>
