<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create account | TapRide Kenya</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-white">
    <main class="mx-auto flex min-h-screen max-w-lg items-center px-6 py-10">
        <section class="w-full rounded-3xl border border-white/10 bg-white/5 p-8 shadow-2xl">
            <div class="mb-8">
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-400">TapRide Kenya</p>
                <h1 class="mt-2 text-3xl font-bold">Create account</h1>
            </div>

            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="grid gap-5">
                @csrf
                <div>
                    <label for="name" class="mb-2 block text-sm font-medium">Full name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 outline-none ring-emerald-400 focus:ring-2">
                </div>
                <div>
                    <label for="email" class="mb-2 block text-sm font-medium">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 outline-none ring-emerald-400 focus:ring-2">
                </div>
                <div>
                    <label for="phone" class="mb-2 block text-sm font-medium">M-Pesa phone number</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" placeholder="254700000000" required class="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 outline-none ring-emerald-400 focus:ring-2">
                </div>
                <div>
                    <label for="role" class="mb-2 block text-sm font-medium">Account type</label>
                    <select id="role" name="role" required class="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 outline-none ring-emerald-400 focus:ring-2">
                        <option value="passenger" @selected(old('role', 'passenger') === 'passenger')>Passenger</option>
                        <option value="conductor" @selected(old('role') === 'conductor')>Conductor</option>
                    </select>
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-medium">Password</label>
                    <input id="password" name="password" type="password" required class="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 outline-none ring-emerald-400 focus:ring-2">
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-medium">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 outline-none ring-emerald-400 focus:ring-2">
                </div>
                <button type="submit" class="w-full rounded-xl bg-emerald-500 px-4 py-3 font-bold text-slate-950 transition hover:bg-emerald-400">Create account</button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-400">
                Already registered?
                <a href="{{ route('login') }}" class="font-bold text-emerald-400 hover:text-emerald-300">Sign in</a>
            </p>
        </section>
    </main>
</body>
</html>
