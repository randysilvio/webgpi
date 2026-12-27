<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\PersidanganController;
use App\Models\AsetGereja;
use App\Models\RisalahSidang;
use App\Models\RiwayatPendidikan;
use App\Models\RiwayatSk;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\TransaksiInduk;
use App\Models\TransaksiMateri;
use App\Models\WadahKategorialKegiatan;
use App\Models\WadahKategorialTransaksi;
use App\Support\Akses;
use App\Support\BerkasPrivat;
use App\Support\Wadah;
use App\Support\Wilayah;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/** Membuka lampiran privat: hanya untuk yang boleh melihat rekaman pemilik berkas itu. */
class BerkasPrivatController extends Controller
{
    public function __invoke(string $jalur)
    {
        abort_unless($this->boleh($jalur), 403, 'Anda tidak berwenang membuka berkas ini.');
        $disk = BerkasPrivat::disk($jalur);
        abort_unless($disk, 404);

        return Storage::disk($disk)->response($jalur, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function boleh(string $jalur): bool
    {
        $folder = collect(['bukti_transaksi/wadah', ...BerkasPrivat::FOLDER])->first(fn ($f) => str_starts_with($jalur, $f.'/'));

        switch ($folder) {
            case 'dokumen_pegawai':
                $r = RiwayatSk::where('file_sk', $jalur)->first() ?? RiwayatPendidikan::where('file_ijazah', $jalur)->first();

                return $r && Akses::boleh('pegawai_lihat') && $this->wilayah($r->pegawai);
            case 'surat_masuk':
                return Akses::boleh('surat') && $this->wilayah(SuratMasuk::where('file_path', $jalur)->first());
            case 'surat_keluar':
                return Akses::boleh('surat') && $this->wilayah(SuratKeluar::where('file_path', $jalur)->first());
            case 'dokumen_aset':
            case 'foto_aset':
                return Akses::boleh('aset') && $this->wilayah(AsetGereja::where('file_dokumen_path', $jalur)->orWhere('foto_aset_path', $jalur)->first());
            case 'bukti_transaksi':
                return Akses::boleh('keuangan_induk') && $this->wilayah(TransaksiInduk::where('file_bukti_path', $jalur)->first());
            case 'bukti_transaksi/wadah':
                $pos = WadahKategorialTransaksi::where('bukti_transaksi', $jalur)->first()?->anggaran;

                return $pos && Akses::boleh('wadah') && Wadah::bolehLihat($pos);
            case 'wadah/kegiatan':
                $k = WadahKategorialKegiatan::where('dokumen_path', $jalur)->first();

                return $k && Akses::boleh('wadah') && Wadah::bolehLihat($k);
            case 'risalah_sidang':
                $q = RisalahSidang::where('file_risalah', $jalur);
                PersidanganController::scopeBaca($q);

                return Akses::boleh('tata_gereja') && $q->exists();
            case 'bukti_transfer_liturgi':
                $t = TransaksiMateri::where('bukti_transfer_path', $jalur)->first();
                $user = Auth::user();

                return $t && ($user->hasAnyRole(['Super Admin', 'Admin Bidang 1'])
                    || ($user->pegawai_id && (int) $t->pegawai_id === (int) $user->pegawai_id));
            default:
                return false;
        }
    }

    private function wilayah($rekaman): bool
    {
        return $rekaman !== null && Wilayah::bolehRekaman(
            $rekaman->klasis_id ? (int) $rekaman->klasis_id : null,
            $rekaman->jemaat_id ? (int) $rekaman->jemaat_id : null
        );
    }
}
