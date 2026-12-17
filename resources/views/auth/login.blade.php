@php
    $gambarLatar = optional(\App\Models\Post::where('status', 'published')->whereNotNull('image_path')->latest('published_at')->first(), function ($p) {
        return Storage::disk('public')->exists($p->image_path) ? Storage::url($p->image_path) : null;
    });
@endphp
<x-guest-layout :background="$gambarLatar">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Selamat datang</h1>
    <p class="mt-1 text-sm text-slate-500">Masuk dengan akun yang diberikan oleh sekretariat.</p>

    <x-auth-session-status class="mt-6 alert alert-success" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div x-data="{ lihat: false }">
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Kata sandi" class="!mb-0" />
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium hover:underline" style="color: #c8102e" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                @endif
            </div>
            <div class="relative mt-1.5">
                <input id="password" :type="lihat ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" class="input pr-10">
                <button type="button" @click="lihat = !lihat" class="absolute inset-y-0 right-0 px-3 text-slate-400 hover:text-slate-600" :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                    <i data-lucide="eye" class="w-4 h-4" x-show="!lihat"></i>
                    <i data-lucide="eye-off" class="w-4 h-4" x-show="lihat" x-cloak></i>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-sm text-slate-600">
            <input id="remember_me" type="checkbox" name="remember"> Ingat saya di perangkat ini
        </label>

        <button type="submit" class="btn w-full h-11 rounded-full text-white" style="background: #c8102e">Masuk</button>
    </form>

    <p class="mt-10 text-center text-sm text-slate-500">
        <a href="{{ route('home') }}" class="hover:text-slate-800">&larr; Kembali ke situs</a>
        @unless(\App\Support\Aplikasi::dipakai())
            <span class="mx-2 text-slate-300">·</span>
            <a href="{{ route('aplikasi.unduh') }}" class="hover:text-slate-800">Unduh aplikasi Android / Windows</a>
        @endunless
    </p>
</x-guest-layout>
