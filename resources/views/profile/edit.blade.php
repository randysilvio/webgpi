<x-app-layout>
    @section('title', 'Profil Saya')
    @section('header-title', 'Profil Saya')

    <div class="max-w-3xl space-y-6">
        <div>
            <h2 class="page-title">Profil saya</h2>
            <p class="page-sub">Kelola nama, email, dan kata sandi akun Anda.</p>
        </div>

        <div class="card card-body sm:p-6">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="card card-body sm:p-6">
            @include('profile.partials.update-password-form')
        </div>
    </div>
</x-app-layout>
