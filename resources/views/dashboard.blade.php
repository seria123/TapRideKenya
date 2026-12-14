<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | TapRide Kenya</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-white">
    <nav class="border-b border-white/10 bg-slate-900">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <span class="font-bold text-emerald-400">TapRide Kenya</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/5">Sign out</button>
            </form>
        </div>
    </nav>
    <main class="mx-auto max-w-6xl px-6 py-10">
        <p class="text-sm font-bold uppercase tracking-widest text-emerald-400">{{ ucfirst($user->role) }} dashboard</p>
        <h1 class="mt-2 text-4xl font-bold">Hello, {{ $user->name }}</h1>

        <div class="mt-8 grid gap-4 md:grid-cols-3">
            @if ($user->isAdmin())
                <a href="/admin" class="rounded-2xl border border-white/10 bg-white/5 p-6 hover:border-emerald-400/50">
                    <p class="text-lg font-bold">Admin panel</p>
                    <p class="mt-2 text-sm text-slate-400">Manage users, trips and payments.</p>
                </a>
            @endif
            @if ($user->isPassenger())
                <div class="rounded-2xl border border-white/10 bg-white/5 p-6">
                    <p class="text-lg font-bold">Passenger mode</p>
                    <p class="mt-2 text-sm text-slate-400">Use the Android app to issue an NFC payment challenge.</p>
                </div>
            @endif
            @if ($user->isConductor())
                <div class="rounded-2xl border border-white/10 bg-white/5 p-6">
                    <p class="text-lg font-bold">Conductor mode</p>
                    <p class="mt-2 text-sm text-slate-400">Use the Android app to scan passenger taps.</p>
                </div>
            @endif
        </div>
    </main>
</body>
</html>
