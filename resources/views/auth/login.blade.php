<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | TapRide Kenya</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-white">
    <main class="mx-auto flex min-h-screen max-w-md items-center px-6">
        <section class="w-full rounded-3xl border border-white/10 bg-white/5 p-8 shadow-2xl">
            <div class="mb-8">
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-400">TapRide Kenya</p>
                <h1 class="mt-2 text-3xl font-bold">Welcome back</h1>
                <p class="mt-2 text-sm text-slate-400">Sign in to your passenger, conductor or admin account.</p>
            </div>

            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="mb-2 block text-sm font-medium">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                        class="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 text-white outline-none ring-emerald-400 focus:ring-2">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-medium">Password</label>
                    <input id="password" name="password" type="password" required
                        class="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 text-white outline-none ring-emerald-400 focus:ring-2">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" name="remember" value="1" class="rounded border-white/20 bg-slate-900">
                    Remember me
                </label>
                <button type="submit" class="w-full rounded-xl bg-emerald-500 px-4 py-3 font-bold text-slate-950 transition hover:bg-emerald-400">Sign in</button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-400">
                No account?
                <a href="{{ route('register') }}" class="font-bold text-emerald-400 hover:text-emerald-300">Create one</a>
            </p>
        </section>
    </main>
</body>
</html>
