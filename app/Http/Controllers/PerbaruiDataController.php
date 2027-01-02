<?php

namespace App\Http\Controllers;

use App\Models\TautanKeluarga;
use App\Models\UsulanPerubahan;
use App\Support\CocokAnggota;
use App\Support\Keluarga;
use App\Support\KolomSensus;
use App\Support\Sensus;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Halaman pembaruan data untuk warga (tanpa login), dibuka dari link WhatsApp.
 * Perubahan tidak langsung mengubah data resmi: masuk antrean verifikasi kantor jemaat.
 * Bila warga menyatakan data sudah benar, keluarga langsung ditandai terverifikasi.
 */
class PerbaruiDataController extends Controller
{
    private function tautan(string $token): ?TautanKeluarga
    {
        if (! TautanKeluarga::tersedia()) {
            return null;
        }
        $t = TautanKeluarga::with(['anggota', 'jemaat'])->where('token', $token)->first();

        return $t && $t->berlaku() ? $t : null;
    }

    public function show(string $token)
    {
        $tautan = $this->tautan($token);
        if (! $tautan) {
            return response()->view('perbarui-data.tidak-berlaku', [], 410);
        }
        if (! $tautan->dibuka_pada) {
            $tautan->forceFill(['dibuka_pada' => now()])->save();
        }

        $keluarga = Keluarga::anggota($tautan->anggota);
        $menunggu = UsulanPerubahan::menunggu()->where('tautan_keluarga_id', $tautan->id)->count();

        return view('perbarui-data.form', compact('tautan', 'keluarga', 'menunggu'));
    }

    public function store(Request $request, string $token)
    {
        $tautan = $this->tautan($token);
        if (! $tautan) {
            return response()->view('perbarui-data.tidak-berlaku', [], 410);
        }
        $keluarga = Keluarga::anggota($tautan->anggota)->keyBy('id');
        $kepala = Keluarga::kepala($keluarga->values());

        $request->validate([
            'anggota' => 'nullable|array',
            'baru' => 'nullable|array|max:15',
            'baru.*.nama_lengkap' => 'nullable|string|max:255',
            'catatan' => 'nullable|string|max:1000',
            'keluarga.alamat_lengkap' => 'nullable|string|max:500',
            'keluarga.nomor_kk' => 'nullable|string|max:30',
        ]);

        $jumlah = 0;
        $catatanUmum = trim((string) $request->input('catatan')) ?: null;

        // Data keluarga (alamat, No. KK) berlaku untuk semua anggota; dicatat pada usulan kepala keluarga.
        $ubahKeluarga = [];
        foreach (array_keys(KolomSensus::KOLOM_KELUARGA) as $k) {
            $baru = KolomSensus::rapikan($k, $request->input("keluarga.$k"));
            if ($baru !== null && $baru !== (string) $kepala->{$k}) {
                $ubahKeluarga[$k] = $baru;
            }
        }

        foreach ($request->input('anggota', []) as $id => $isi) {
            $orang = $keluarga->get((int) $id);
            if (! $orang || ! is_array($isi)) {
                continue;
            }
            $isi = array_filter($isi, fn ($v) => $v === null || is_scalar($v));
            [$ubah, $lama] = $this->selisih($orang, $isi);
            $laporan = in_array($isi['laporan'] ?? null, ['meninggal', 'pindah'], true) ? $isi['laporan'] : null;
            $kelKini = $orang->id === $kepala->id ? $ubahKeluarga : [];

            if (! $ubah && ! $laporan && ! $kelKini) {
                continue;
            }
            $data = ['ubah' => $ubah, 'lama' => $lama, 'keluarga' => $kelKini];
            if ($laporan === 'meninggal') {
                $data['tanggal_meninggal'] = $this->tanggal($isi['tanggal_meninggal'] ?? null) ?? now()->toDateString();
            }
            UsulanPerubahan::updateOrCreate(
                ['tautan_keluarga_id' => $tautan->id, 'anggota_jemaat_id' => $orang->id, 'status' => 'menunggu'],
                ['jemaat_id' => $orang->jemaat_id, 'kepala_id' => $kepala->id, 'data' => $data, 'laporan' => $laporan,
                    'catatan' => trim((string) ($isi['keterangan'] ?? '')) ?: $catatanUmum]
            );
            $jumlah++;
            if ($kelKini) {
                $ubahKeluarga = [];
            }
        }

        if ($ubahKeluarga) {
            UsulanPerubahan::updateOrCreate(
                ['tautan_keluarga_id' => $tautan->id, 'anggota_jemaat_id' => $kepala->id, 'status' => 'menunggu'],
                ['jemaat_id' => $kepala->jemaat_id, 'kepala_id' => $kepala->id, 'data' => ['ubah' => [], 'lama' => [], 'keluarga' => $ubahKeluarga], 'catatan' => $catatanUmum]
            );
            $jumlah++;
        }

        foreach ($request->input('baru', []) as $isi) {
            if (! is_array($isi) || trim((string) ($isi['nama_lengkap'] ?? '')) === '') {
                continue;
            }
            $ubah = [];
            foreach (array_keys(KolomSensus::KOLOM) as $k) {
                $v = KolomSensus::rapikan($k, $isi[$k] ?? null);
                if ($v !== null && $this->sah($k, $v)) {
                    $ubah[$k] = $v;
                }
            }
            // Dikirim ulang: usulan orang yang sama diperbarui, bukan ditambah.
            $sama = UsulanPerubahan::menunggu()->where('tautan_keluarga_id', $tautan->id)->whereNull('anggota_jemaat_id')->get()
                ->first(fn ($u) => CocokAnggota::nama($u->data['ubah']['nama_lengkap'] ?? '') === CocokAnggota::nama($ubah['nama_lengkap'] ?? '')
                    && in_array($ubah['tanggal_lahir'] ?? null, [null, $u->data['ubah']['tanggal_lahir'] ?? null], true));
            ($sama ?? new UsulanPerubahan)->fill([
                'tautan_keluarga_id' => $tautan->id, 'jemaat_id' => $kepala->jemaat_id, 'anggota_jemaat_id' => null, 'status' => 'menunggu',
                'kepala_id' => $kepala->id, 'data' => ['ubah' => $ubah + ($sama->data['ubah'] ?? []), 'lama' => [], 'keluarga' => []], 'catatan' => $catatanUmum,
            ])->save();
            $jumlah++;
        }

        if ($jumlah === 0) {
            // Tidak ada yang berubah: warga memastikan data sudah benar.
            Sensus::tandaiKeluarga($kepala);

            return view('perbarui-data.selesai', ['tautan' => $tautan, 'konfirmasi' => true]);
        }

        return view('perbarui-data.selesai', ['tautan' => $tautan, 'konfirmasi' => false, 'jumlah' => $jumlah]);
    }

    /** Kolom yang benar-benar berubah: [baru, lama]. NIK yang dikosongkan berarti tidak diubah. */
    private function selisih($orang, array $isi): array
    {
        $ubah = [];
        $lama = [];
        foreach (array_keys(KolomSensus::KOLOM) as $k) {
            if (! array_key_exists($k, $isi)) {
                continue;
            }
            $baru = KolomSensus::rapikan($k, $isi[$k]);
            if ($baru === null || ! $this->sah($k, $baru)) {
                continue; // mengosongkan isian tidak menghapus data lama
            }
            $kini = $orang->{$k};
            $kini = $kini instanceof \DateTimeInterface ? $kini->format('Y-m-d') : ($kini === null ? null : (string) $kini);
            if (str_starts_with($k, 'tanggal_') && $kini) {
                $kini = substr($kini, 0, 10);
            }
            if ($baru !== $kini) {
                $ubah[$k] = $baru;
                $lama[$k] = $kini;
            }
        }

        return [$ubah, $lama];
    }

    private function sah(string $kolom, $nilai): bool
    {
        $pilihan = KolomSensus::pilihan($kolom);
        if ($pilihan) {
            return in_array($nilai, $pilihan, true);
        }
        if ($kolom === 'nik') {
            return strlen($nilai) === 16;
        }
        if (str_starts_with($kolom, 'tanggal_')) {
            return $nilai <= now()->toDateString();
        }

        return mb_strlen((string) $nilai) <= 255;
    }

    private function tanggal($v): ?string
    {
        try {
            return $v ? Carbon::parse($v)->min(now())->toDateString() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
