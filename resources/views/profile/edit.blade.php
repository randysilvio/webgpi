<x-app-layout>
    @section('title', 'Profil Saya')
    @section('header-title', 'Profil Saya')

    <div class="max-w-3xl space-y-6">
        <div>
            <h2 class="page-title">Profil saya</h2>
            <p class="page-sub">Kelola nama, email, dan kata sandi akun Anda.</p>
        </div>

        @if(Auth::user()->wajib_ganti_sandi && ! session()->has('impersonate_by'))
            <div class="alert alert-warning"><span>Akun ini masih memakai kata sandi awal. Ganti kata sandinya di bawah untuk mulai memakai aplikasi.</span></div>
            <div class="card card-body sm:p-6">
                @include('profile.partials.update-password-form')
            </div>
        @endif

        <div class="card card-body sm:p-6">
            @include('profile.partials.update-profile-information-form')
        </div>

        @unless(Auth::user()->wajib_ganti_sandi && ! session()->has('impersonate_by'))
            <div class="card card-body sm:p-6">
                @include('profile.partials.update-password-form')
            </div>
        @endunless
    </div>
</x-app-layout>
