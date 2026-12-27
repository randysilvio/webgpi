<section>
    <header>
        <h3 class="card-title">Informasi akun</h3>
        <p class="page-sub">Nama dan email yang dipakai untuk masuk ke sistem.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-4 max-w-md">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Nama" />
            <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autocomplete="name" />
            <x-input-error class="mt-1" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-1" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="text-sm mt-2 text-slate-700">
                    Email Anda belum terverifikasi.
                    <button form="send-verification" class="font-medium text-brand-700 hover:underline">Kirim ulang tautan verifikasi</button>
                </p>
                @if (session('status') === 'verification-link-sent')
                    <p class="mt-2 text-sm text-emerald-700">Tautan verifikasi baru sudah dikirim ke email Anda.</p>
                @endif
            @endif
        </div>

        <div>
            <x-input-label for="kata_sandi_email" value="Kata sandi saat ini (diisi bila mengganti email)" />
            <x-text-input id="kata_sandi_email" name="kata_sandi_email" type="password" autocomplete="current-password" />
            <x-input-error class="mt-1" :messages="$errors->get('kata_sandi_email')" />
        </div>

        <div class="flex items-center gap-3 pt-1">
            <x-primary-button>Simpan</x-primary-button>
            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)" class="text-sm text-emerald-700">Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
