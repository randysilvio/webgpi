<x-guest-layout>
    <h1 class="page-title">Masuk ke sistem</h1>
    <p class="page-sub">Gunakan akun yang diberikan oleh sekretariat.</p>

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
                    <a class="text-sm font-medium text-brand-700 hover:underline underline-offset-4" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                @endif
            </div>
            <div class="relative mt-1.5">
                <input id="password" :type="lihat ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" class="input pr-16">
                <button type="button" @click="lihat = !lihat" class="absolute inset-y-0 right-0 px-3 text-[13px] font-medium text-brand-700 hover:underline" :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" x-text="lihat ? 'Tutup' : 'Lihat'">Lihat</button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-sm text-slate-600">
            <input id="remember_me" type="checkbox" name="remember"> Ingat saya di perangkat ini
        </label>

        <button type="submit" class="btn-primary w-full h-11">Masuk</button>
    </form>

    <div class="mt-10 pt-6 border-t border-slate-200 flex flex-col gap-2 text-sm">
        <a href="{{ route('home') }}" class="text-brand-700 hover:underline underline-offset-4">Kembali ke situs sinode</a>
        @unless(\App\Support\Aplikasi::dipakai())
            <a href="{{ route('aplikasi.unduh') }}" class="text-brand-700 hover:underline underline-offset-4">Unduh aplikasi Android / Windows</a>
        @endunless
    </div>
</x-guest-layout>
