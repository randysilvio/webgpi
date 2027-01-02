<section>
    <header>
        <h3 class="card-title">Ganti kata sandi</h3>
        <p class="page-sub">Gunakan kata sandi yang panjang dan tidak mudah ditebak.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-5 space-y-4 max-w-md">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" value="Kata sandi saat ini" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="update_password_password" value="Kata sandi baru" />
            <x-text-input id="update_password_password" name="password" type="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" value="Ulangi kata sandi baru" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1" />
        </div>

        @if($user->wajib_ganti_sandi && ! session()->has('impersonate_by'))
            <p class="text-sm text-slate-600">{{ \App\Support\PelindunganData::PETUGAS }}</p>
        @endif

        <div class="flex items-center gap-3 pt-1">
            <x-primary-button>Simpan kata sandi</x-primary-button>
            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)" class="text-sm text-emerald-700">Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
