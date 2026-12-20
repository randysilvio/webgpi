@extends('layouts.app')

@section('title', 'Tulis Berita')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="flex items-center gap-3 mb-5">
        <a href="{{ route('admin.posts.index') }}" class="btn-icon" title="Kembali"><i data-lucide="arrow-left"></i></a>
        <div>
            <h2 class="page-title">Tulis Berita</h2>
            <p class="page-sub">{{ $redaksi ? 'Berita langsung tayang di situs setelah diterbitkan.' : 'Berita akan diperiksa redaksi (Admin Bidang 4) sebelum tayang.' }}</p>
        </div>
    </div>

    <form action="{{ route('admin.posts.store') }}" method="POST" enctype="multipart/form-data"
          x-data="drafBerita()" x-init="pulihkan()" @input.debounce.800ms="simpan()">
        @csrf
        <div class="card overflow-hidden">
            <div class="p-5 sm:p-6 space-y-5">
                <div x-show="dipulihkan" x-cloak class="alert alert-info !mb-0 justify-between">
                    <span>Tulisan yang belum tersimpan sebelumnya dipulihkan.</span>
                    <button type="button" class="font-semibold underline" @click="buangDraf()">Mulai dari kosong</button>
                </div>

                <div>
                    <label class="label" for="judul">Judul <span class="text-red-600">*</span></label>
                    <input type="text" id="judul" name="title" x-ref="judul" value="{{ old('title') }}" required maxlength="255" autofocus
                           class="input w-full text-base" placeholder="mis. Ibadah Syukur HUT Jemaat Imanuel ke-50">
                    @error('title') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                @include('admin.posts._foto-berita', ['fotoAwal' => $fotoAwal ?? null])

                <div>
                    <label class="label" for="isi">Isi berita <span class="text-red-600">*</span></label>
                    <textarea id="isi" name="content" x-ref="isi" rows="10" required class="input w-full leading-relaxed"
                              placeholder="Apa, siapa, kapan, di mana, dan bagaimana kegiatannya berlangsung...">{{ old('content', $teksAwal ?? '') }}</textarea>
                    @error('content') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                @if($redaksi)
                    <div x-show="jadwal" x-cloak class="grid grid-cols-2 gap-3 max-w-md">
                        <div>
                            <label class="label">Tanggal tayang</label>
                            <input type="date" name="published_at_date" value="{{ old('published_at_date') }}" min="{{ now()->toDateString() }}" class="input w-full" :required="jadwal">
                        </div>
                        <div>
                            <label class="label">Jam (WIT)</label>
                            <input type="time" name="published_at_time" value="{{ old('published_at_time', '07:00') }}" class="input w-full">
                        </div>
                        @error('published_at_date') <p class="field-error col-span-2">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>

            <div class="px-5 sm:px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-end gap-2">
                <a href="{{ route('admin.posts.index') }}" class="btn-ghost mr-auto">Batal</a>
                <button type="submit" name="aksi" value="draf" class="btn-light">Simpan draf</button>
                @if($redaksi)
                    <button type="button" class="btn-light" @click="jadwal = ! jadwal" x-text="jadwal ? 'Tayang sekarang saja' : 'Atur jadwal'"></button>
                    <button type="submit" name="aksi" :value="jadwal ? 'jadwal' : 'terbit'" value="terbit" class="btn-primary">
                        <i data-lucide="send"></i> <span x-text="jadwal ? 'Jadwalkan' : 'Terbitkan sekarang'">Terbitkan sekarang</span>
                    </button>
                @else
                    <button type="submit" name="aksi" value="kirim" class="btn-primary"><i data-lucide="send"></i> Kirim ke redaksi</button>
                @endif
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
// Tulisan disimpan sementara di peramban agar tidak hilang bila sinyal putus atau halaman tertutup.
function drafBerita() {
    const KUNCI = 'drafBerita.baru';
    return {
        jadwal: @js(old('aksi') === 'jadwal'), dipulihkan: false,
        pulihkan() {
            if (this.$refs.judul.value || this.$refs.isi.value) return;
            try {
                const d = JSON.parse(localStorage.getItem(KUNCI) || 'null');
                if (d && (d.judul || d.isi)) { this.$refs.judul.value = d.judul || ''; this.$refs.isi.value = d.isi || ''; this.dipulihkan = true; }
            } catch (e) {}
        },
        simpan() { try { localStorage.setItem(KUNCI, JSON.stringify({ judul: this.$refs.judul.value, isi: this.$refs.isi.value })); } catch (e) {} },
        buangDraf() { localStorage.removeItem(KUNCI); this.$refs.judul.value = ''; this.$refs.isi.value = ''; this.dipulihkan = false; this.$refs.judul.focus(); },
    };
}
</script>
@endpush
@endsection
