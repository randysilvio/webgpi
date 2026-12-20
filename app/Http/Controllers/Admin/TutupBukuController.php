<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Akses;
use App\Support\BukuKas;
use App\Support\Periode;
use App\Support\Wadah;
use App\Support\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Tutup buku dan buka kembali periode buku kas.
 * Menutup: pemilik buku. Membuka kembali: Super Admin / Admin Bidang 2 dengan alasan.
 */
class TutupBukuController extends Controller
{
    public function tutup(Request $request)
    {
        $data = $request->validate([
            'jenis' => 'required|in:induk,jemaat,wadah',
            'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'buku'  => ['required_if:jenis,wadah', 'nullable', 'regex:'.Wadah::POLA_BUKU],
        ]);

        $buku = $data['jenis'] === 'wadah'
            ? (Wadah::bolehTutupBuku($data['buku']) ? $data['buku'] : null)
            : $this->bukuMilikPengguna($data['jenis']);
        abort_unless($buku, 403, 'Buku ini hanya dapat ditutup oleh kantor pemiliknya.');

        $bulan = Carbon::createFromFormat('Y-m-d', $data['bulan'].'-01')->startOfMonth();
        if (! array_key_exists($bulan->format('Y-m'), Periode::bulanBisaDitutup($buku))) {
            return back()->with('error', 'Bulan itu tidak dapat ditutup: belum berakhir atau sudah ditutup sebelumnya.');
        }

        Periode::tutup($buku, $bulan);

        return back()->with('success', 'Buku ditutup sampai '.$bulan->copy()->endOfMonth()->translatedFormat('d F Y').'. Transaksi periode itu kini terkunci.');
    }

    public function buka(Request $request)
    {
        abort_unless(Periode::bolehMembuka(), 403, 'Membuka kembali periode hanya dapat dilakukan oleh Bidang 2.');

        $data = $request->validate([
            'buku'   => ['required', 'regex:/^(induk:sinode|induk:klasis:\d+|jemaat:\d+|wadah:\d+:(sinode|klasis:\d+|jemaat:\d+))$/'],
            'bulan'  => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'alasan' => 'required|string|min:5|max:255',
        ], [], ['alasan' => 'alasan pembukaan']);

        if (! array_key_exists($data['bulan'], Periode::bulanBisaDibuka($data['buku']))) {
            return back()->with('error', 'Bulan itu tidak sedang terkunci.');
        }

        $mulai = Carbon::createFromFormat('Y-m-d', $data['bulan'].'-01');
        Periode::buka($data['buku'], $mulai, $data['alasan']);

        return back()->with('success', 'Periode mulai '.$mulai->translatedFormat('F Y').' dibuka kembali untuk koreksi. Tutup lagi setelah selesai.');
    }

    /** Kode buku yang boleh ditutup pengguna ini, atau null. */
    private function bukuMilikPengguna(string $jenis): ?string
    {
        $user = Auth::user();

        if ($jenis === 'jemaat') {
            return $user->hasRole('Admin Jemaat') && Wilayah::jemaatId()
                ? Periode::bukuJemaat(Wilayah::jemaatId())
                : null;
        }

        if (! Akses::bolehUbah('keuangan_induk') || ! in_array(Wilayah::level(), ['sinode', 'klasis'], true)) {
            return null;
        }

        return Periode::bukuInduk(BukuKas::milikPengguna()['klasis_id']);
    }
}
