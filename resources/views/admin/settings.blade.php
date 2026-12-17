@extends('layouts.app')

@section('title', 'Pusat Konfigurasi Sistem')
@section('header-title', 'Konfigurasi Sistem')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center border-b border-slate-200 pb-4 mb-6">
        <div>
            <h2 class="text-xl font-semibold text-slate-900">Pusat Konfigurasi Sistem & Otoritas</h2>
            <p class="text-xs text-slate-600 mt-1">Sistem kendali identitas portal dan matriks pembagian modul kerja.</p>
        </div>
    </div>

    {{-- Form Utama --}}
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- MATRIKS HAK AKSES (baca saja; sumber: App\Support\Akses) --}}
        @php
            $labelModul = [
                'anggota' => 'Anggota jemaat & atestasi', 'jemaat_lihat' => 'Data jemaat', 'klasis_lihat' => 'Data klasis',
                'sakramen' => 'Baptis, sidi & nikah', 'tata_gereja' => 'Tata gereja', 'jurnal' => 'Jurnal pastoral', 'bursa' => 'Katalog tata ibadah',
                'wadah' => 'Wadah kategorial', 'wadah_master' => 'Master jenis wadah',
                'keuangan_induk' => 'Buku kas sinode/klasis', 'keuangan_jemaat' => 'Kas jemaat', 'mata_anggaran' => 'Kode akun', 'aset' => 'Aset & inventaris',
                'pegawai_lihat' => 'Pegawai & pendeta', 'pegawai_kelola' => 'Mutasi & kelola pegawai',
                'surat' => 'Persuratan', 'laporan' => 'Laporan', 'berita' => 'Berita', 'web' => 'Website & pengaturan', 'pengguna' => 'Pengguna',
            ];
            $peranMatriks = ['Super Admin', 'Admin Sinode', 'Admin Bidang 1', 'Admin Bidang 2', 'Admin Bidang 3', 'Admin Bidang 4', 'Admin Klasis', 'Admin Jemaat', 'Pendeta'];
        @endphp
        <div class="card overflow-hidden">
            <div class="card-body pb-3">
                <h3 class="text-sm font-semibold text-slate-900">Hak akses per peran</h3>
                <p class="text-xs text-slate-500 mt-1">Ditetapkan dalam sistem agar menu selalu sama dengan izin server dan tidak ada dua bidang yang mengubah data yang sama. <strong>Kelola</strong> = dapat menambah/mengubah (klasis &amp; jemaat hanya untuk wilayahnya), <strong>Lihat</strong> = baca saja. Peran pengguna diatur di menu Pengguna.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-y border-slate-200 text-slate-500">
                            <th class="px-4 py-2 text-left font-semibold">Modul</th>
                            @foreach($peranMatriks as $peran)<th class="px-2 py-2 font-semibold text-center whitespace-nowrap">{{ str_replace('Admin ', '', $peran) }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($labelModul as $kunci => $label)
                            @php
                                $lihat = \App\Support\Akses::MODUL[$kunci] ?? [];
                                $kelola = \App\Support\Akses::KELOLA[$kunci] ?? $lihat;
                            @endphp
                            <tr>
                                <td class="px-4 py-2 text-slate-800 whitespace-nowrap">{{ $label }}</td>
                                @foreach($peranMatriks as $peran)
                                    <td class="px-2 py-2 text-center">
                                        @if(in_array($peran, $kelola, true) && in_array($peran, $lihat, true))
                                            <span class="badge-sukses">Kelola</span>
                                        @elseif(in_array($peran, $lihat, true))
                                            <span class="badge-netral">Lihat</span>
                                        @else
                                            <span class="text-slate-300">–</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 1. IDENTITAS WEBSITE --}}
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus mt-8">
            <h3 class="text-xs font-semibold text-slate-800 mb-4 border-b border-slate-200 pb-2">
                Identitas Eksternal Portal
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="label">Nama Organisasi / Portal</label>
                    <input type="text" name="site_name" value="{{ old('site_name', $setting->site_name ?? '') }}" class="input w-full bg-slate-50">
                </div>
                <div>
                    <label class="label">Moto / Tagline</label>
                    <input type="text" name="site_tagline" value="{{ old('site_tagline', $setting->site_tagline ?? '') }}" class="input w-full bg-slate-50">
                </div>
                <div class="md:col-span-2">
                    <label class="label">Lambang / Logo Resmi</label>
                    <div class="flex items-center gap-4">
                        <div class="w-20 h-20 bg-slate-100 rounded-lg border border-slate-300 flex items-center justify-center overflow-hidden relative shadow-inner">
                            @if ($setting->logo_path && Storage::disk('public')->exists($setting->logo_path))
                                <img src="{{ Storage::url($setting->logo_path) }}" id="preview-logo" class="object-contain h-full w-full p-2">
                            @else
                                <span class="text-xs text-slate-400 font-bold absolute">Kosong</span>
                                <img id="preview-logo" class="hidden object-contain h-full w-full p-2 absolute z-10 bg-white">
                            @endif
                        </div>
                        <div class="flex-1">
                            <input type="file" name="site_logo" accept="image/*" onchange="previewImage(this, 'preview-logo')" class="w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:bg-slate-800 file:text-white hover:file:bg-slate-900 cursor-pointer">
                            <p class="text-xs text-slate-500 mt-2"><i data-lucide="info"></i> Format transparan (PNG). Maks 2MB.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. KONTEN LANDING PAGE --}}
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus">
            <h3 class="text-xs font-semibold text-slate-800 mb-4 border-b border-slate-200 pb-2">
                Konten Beranda Terbuka
            </h3>
            <div class="space-y-6">
                <div>
                    <label class="label">Kalimat Selamat Datang (Hero Text)</label>
                    <textarea name="hero_text" rows="2" class="input w-full bg-slate-50">{{ old('hero_text', $setting->hero_text ?? '') }}</textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="label">Profil Sejarah (Tentang Kami)</label>
                        <textarea name="about_us" rows="5" class="input w-full bg-slate-50">{{ old('about_us', $setting->about_us ?? '') }}</textarea>
                    </div>
                    <div>
                        <label class="label">Visi & Misi Pelayanan</label>
                        <textarea name="vision" rows="5" class="input w-full bg-slate-50">{{ old('vision', $setting->vision ?? '') }}</textarea>
                    </div>
                </div>
                <div>
                    <label class="label">Ilustrasi Latar Belakang</label>
                    <div class="flex items-center gap-4">
                        <div class="w-32 h-20 bg-slate-100 rounded-lg border border-slate-300 flex items-center justify-center overflow-hidden relative shadow-inner">
                            @if ($setting->about_image_path && Storage::disk('public')->exists($setting->about_image_path))
                                <img src="{{ Storage::url($setting->about_image_path) }}" id="preview-about" class="object-cover h-full w-full">
                            @else
                                <span class="text-xs text-slate-400 font-bold absolute">Kosong</span>
                                <img id="preview-about" class="hidden object-cover h-full w-full absolute z-10 bg-white">
                            @endif
                        </div>
                        <input type="file" name="about_image" accept="image/*" onchange="previewImage(this, 'preview-about')" class="w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-xs file:font-bold file:uppercase file:bg-slate-800 file:text-white hover:file:bg-slate-900 cursor-pointer">
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. KONTAK & ALAMAT --}}
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus">
            <h3 class="text-xs font-semibold text-slate-800 mb-4 border-b border-slate-200 pb-2">
                Kontak Resmi & Jam Kerja
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                    <label class="label">Alamat Kantor Sinode</label>
                    <textarea name="contact_address" rows="2" class="input w-full bg-slate-50">{{ old('contact_address', $setting->contact_address ?? '') }}</textarea>
                </div>
                <div>
                    <label class="label">Nomor Kontak Pusat</label>
                    <input type="text" name="contact_phone" value="{{ old('contact_phone', $setting->contact_phone ?? '') }}" class="input w-full bg-slate-50">
                </div>
                <div>
                    <label class="label">Surat Elektronik (Email)</label>
                    <input type="email" name="contact_email" value="{{ old('contact_email', $setting->contact_email ?? '') }}" class="input w-full bg-slate-50">
                </div>
                <div>
                    <label class="label">Tautan Web Resmi</label>
                    <input type="url" name="contact_website" value="{{ old('contact_website', $setting->contact_website ?? '') }}" class="input w-full bg-slate-50">
                </div>
                <div>
                    <label class="label">Jam Pelayanan Eksternal</label>
                    <input type="text" name="work_hours" value="{{ old('work_hours', $setting->work_hours ?? '') }}" class="input w-full bg-slate-50">
                </div>
            </div>
        </div>

        {{-- 4. MEDIA SOSIAL & FOOTER --}}
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-halus">
            <h3 class="text-xs font-semibold text-slate-800 mb-4 border-b border-slate-200 pb-2">
                <i data-lucide="share-2" class="text-brand-800"></i> Publikasi Media Sosial
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label class="label">Tautan Facebook</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400"><i class="fab fa-facebook"></i></span>
                        <input type="url" name="social_facebook" value="{{ old('social_facebook', $setting->social_facebook ?? '') }}" class="input w-full pl-10 bg-slate-50">
                    </div>
                </div>
                <div>
                    <label class="label">Tautan YouTube</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400"><i class="fab fa-youtube"></i></span>
                        <input type="url" name="social_youtube" value="{{ old('social_youtube', $setting->social_youtube ?? '') }}" class="input w-full pl-10 bg-slate-50">
                    </div>
                </div>
                <div>
                    <label class="label">Tautan Instagram</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400"><i class="fab fa-instagram"></i></span>
                        <input type="url" name="social_instagram" value="{{ old('social_instagram', $setting->social_instagram ?? '') }}" class="input w-full pl-10 bg-slate-50">
                    </div>
                </div>
                <div>
                    <label class="label">Tautan Twitter / X</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400"><i class="fab fa-twitter"></i></span>
                        <input type="url" name="social_twitter" value="{{ old('social_twitter', $setting->social_twitter ?? '') }}" class="input w-full pl-10 bg-slate-50">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-200 pt-4">
                <label class="label">Teks Penutup (Footer)</label>
                <textarea name="footer_description" rows="2" class="input w-full bg-slate-50">{{ old('footer_description', $setting->footer_description ?? '') }}</textarea>
            </div>
        </div>

        {{-- TOMBOL SIMPAN --}}
        <div class="flex justify-end pt-2 pb-10">
            <button type="submit" class="bg-brand-800 hover:bg-brand-900 text-white px-8 py-3 rounded-lg text-xs font-bold shadow-sm transition flex items-center">
                <i data-lucide="save"></i> Terapkan Pembaruan
            </button>
        </div>

    </form>
</div>

@push('scripts')
<script>
    // Membuka/Menutup Dropdown Panel
    function toggleSettingsDropdown(button) {
        const currentContainer = button.closest('.dropdown-container');
        const currentMenu = currentContainer.querySelector('.settings-dropdown-panel');

        // Tutup semua dropdown lain yang sedang terbuka
        document.querySelectorAll('.dropdown-container').forEach(container => {
            if (container !== currentContainer) {
                container.querySelector('.settings-dropdown-panel').classList.add('hidden');
                container.querySelector('.settings-dropdown-panel').classList.remove('flex');
            }
        });

        // Toggle dropdown yang diklik
        if (currentMenu.classList.contains('hidden')) {
            currentMenu.classList.remove('hidden');
            currentMenu.classList.add('flex');
        } else {
            currentMenu.classList.add('hidden');
            currentMenu.classList.remove('flex');
        }
    }

    // Mengubah teks placeholder tombol saat item dicentang/dilepas
    function updateDropdownPlaceholder(checkbox) {
        const container = checkbox.closest('.dropdown-container');
        const placeholder = container.querySelector('.placeholder-text');
        const checkedBoxes = container.querySelectorAll('.checkbox-item:checked');
        
        if (checkedBoxes.length > 0) {
            const names = Array.from(checkedBoxes).map(cb => cb.value);
            placeholder.innerHTML = 'Akses: ' + names.join(', ');
            placeholder.classList.remove('text-red-700');
        } else {
            placeholder.innerHTML = '<span class="text-red-700">Pusat Sinode / Super Admin</span>';
        }
    }

    // Menutup dropdown jika admin mengklik di luar area menu dropdown
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown-container')) {
            document.querySelectorAll('.dropdown-container').forEach(container => {
                container.querySelector('.settings-dropdown-panel').classList.add('hidden');
                container.querySelector('.settings-dropdown-panel').classList.remove('flex');
            });
        }
    });

    function previewImage(input, imgId) {
        const preview = document.getElementById(imgId);
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
@endpush
@endsection