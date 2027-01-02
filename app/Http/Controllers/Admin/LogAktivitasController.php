<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Support\Aktivitas;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Halaman Log Aktivitas (Super Admin). Hanya membaca: catatan tidak dapat diubah atau dihapus dari web. */
class LogAktivitasController extends Controller
{
    private const SARING = ['cari', 'aksi', 'bagian', 'dari', 'sampai'];

    public function index(Request $request)
    {
        if (! Aktivitas::tersedia()) {
            return view('admin.log_aktivitas.index', ['log' => null, 'bagian' => []]);
        }

        $teks = fn (string $k) => is_string($request->query($k)) ? trim($request->query($k)) : '';
        $tanggal = fn (string $k) => Carbon::canBeCreatedFromFormat($teks($k), 'Y-m-d') ? Carbon::createFromFormat('Y-m-d', $teks($k)) : null;

        $log = LogAktivitas::with(['user:id,name,email', 'penyamar:id,name'])
            ->when($teks('cari'), function ($q, $cari) {
                $pola = '%'.addcslashes($cari, '%_\\').'%';
                $akun = User::where('name', 'like', $pola)->orWhere('email', 'like', $pola)->pluck('id');
                $q->where(fn ($w) => $w->where('nama_akun', 'like', $pola)->orWhere('keterangan', 'like', $pola)
                    ->orWhereIn('user_id', $akun)->orWhereIn('penyamar_id', $akun));
            })
            ->when($teks('aksi'), fn ($q, $a) => $q->where('aksi', $a))
            ->when($teks('bagian'), fn ($q, $b) => $q->where('bagian', $b))
            ->when($tanggal('dari'), fn ($q, $t) => $q->where('created_at', '>=', $t->startOfDay()))
            ->when($tanggal('sampai'), fn ($q, $t) => $q->where('created_at', '<=', $t->endOfDay()))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.log_aktivitas.index', ['log' => $log, 'bagian' => Aktivitas::bagian(), 'saring' => array_map($teks, array_combine(self::SARING, self::SARING))]);
    }
}
