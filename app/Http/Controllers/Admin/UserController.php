<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Klasis; 
use App\Models\Jemaat; 
use App\Models\Pegawai; 
use App\Models\JenisWadahKategorial;
use App\Support\Aktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role; 
use Illuminate\Validation\Rules; 
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
        // Terapkan perlindungan Super Admin ke semua fungsi, KECUALI fungsi berhenti menyamar
        $this->middleware('role:Super Admin')->except(['stopImpersonate']);
    }

    public function index(Request $request)
    {
        $query = User::with(['roles', 'klasisTugas', 'jemaatTugas', 'pegawai', 'jenisWadah'])->latest();

        if ($request->filled('search')) {
             $searchTerm = '%' . $request->search . '%';
             $query->where(function($q) use ($searchTerm) {
                 $q->where('name', 'like', $searchTerm)
                   ->orWhere('email', 'like', $searchTerm);
             });
         }

        $users = $query->paginate(15)->appends($request->query());
        return view('admin.user.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::all(); // Object
        $pegawais = Pegawai::orderBy('nama_lengkap', 'asc')->get();
        $klasisList = Klasis::orderBy('nama_klasis', 'asc')->get();
        $jemaatList = Jemaat::orderBy('nama_jemaat', 'asc')->get(); // Load semua untuk create
        $jenisWadahs = JenisWadahKategorial::orderBy('nama_wadah', 'asc')->get();

        return view('admin.user.create', compact('roles', 'pegawais', 'klasisList', 'jemaatList', 'jenisWadahs'));
    }

    public function store(Request $request)
    {
        $this->rapikanWilayah($request);

        $validatedData = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'roles' => ['required', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
            'pegawai_id' => ['nullable', 'exists:pegawai,id', 'unique:'.User::class.',pegawai_id'],
            'klasis_id' => ['nullable', 'exists:klasis,id'],
            'jemaat_id' => ['nullable', 'exists:jemaat,id'],
            'jenis_wadah_id' => ['nullable', 'exists:jenis_wadah_kategorial,id'],
        ]);
        $this->periksaPengurusWadah($request);

        try {
            $user = User::create([
                'name' => $validatedData['name'],
                'email' => $validatedData['email'],
                'password' => Hash::make($validatedData['password']),
                'pegawai_id' => $validatedData['pegawai_id'] ?? null,
                'klasis_id' => $validatedData['klasis_id'] ?? null,
                'jemaat_id' => $validatedData['jemaat_id'] ?? null,
                'jenis_wadah_id' => $validatedData['jenis_wadah_id'] ?? null,
            ]);

            $this->wajibGantiSandi($user);

            $rolesToSync = $validatedData['roles'];
            // Proteksi Super Admin (Opsional jika user login bukan ID 1)
            if (Auth::check() && Auth::id() != 1) {
                $rolesToSync = array_filter($rolesToSync, fn($r) => $r !== 'Super Admin');
            }
            $user->assignRole($rolesToSync);
            Aktivitas::peran($user, [], array_values($rolesToSync));

            return redirect()->route('admin.users.index')->with('success', 'User baru berhasil dibuat.');

        } catch (\Exception $e) {
             Log::error('Gagal buat user: ' . $e->getMessage());
             return back()->with('error', 'Gagal membuat pengguna. Silakan periksa isian lalu coba lagi.')->withInput();
        }
    }

    public function show($id)
    {
        $user = User::with(['roles', 'klasisTugas', 'jemaatTugas', 'pegawai', 'jenisWadah'])->findOrFail($id);
        return view('admin.user.show', compact('user'));
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);

        $roles = Role::all();
        $pegawais = Pegawai::orderBy('nama_lengkap', 'asc')->get();
        $klasisList = Klasis::orderBy('nama_klasis', 'asc')->get();
        $jenisWadahs = JenisWadahKategorial::orderBy('nama_wadah', 'asc')->get();
        
        $jemaatList = collect();
        if ($user->klasis_id) {
            $jemaatList = Jemaat::where('klasis_id', $user->klasis_id)->orderBy('nama_jemaat')->get();
        }

        $userRoles = $user->roles->pluck('name')->toArray();

        return view('admin.user.edit', compact(
            'user', 'roles', 'pegawais', 'klasisList', 'jenisWadahs', 'jemaatList', 'userRoles'
        ));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $this->rapikanWilayah($request);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$id],
            'roles' => ['required', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'pegawai_id' => ['nullable', 'exists:pegawai,id', Rule::unique('users', 'pegawai_id')->ignore($user->id)],
            'klasis_id' => ['nullable', 'exists:klasis,id'],
            'jemaat_id' => ['nullable', 'exists:jemaat,id'],
            'jenis_wadah_id' => ['nullable', 'exists:jenis_wadah_kategorial,id'],
        ]);
        $this->periksaPengurusWadah($request);

        try {
            $data = [
                'name' => $request->name,
                'email' => $request->email,
                'pegawai_id' => $request->pegawai_id,
                'klasis_id' => $request->klasis_id,
                'jemaat_id' => $request->jemaat_id,
                'jenis_wadah_id' => $request->jenis_wadah_id,
            ];

            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }

            $rolesBaru = $request->roles;
            if ($user->hasRole('Super Admin') && ! in_array('Super Admin', $rolesBaru, true)) {
                if ((int) $user->id === (int) Auth::id()) {
                    return back()->with('error', 'Anda tidak dapat mencabut peran Super Admin dari akun Anda sendiri.')->withInput();
                }
                if (User::role('Super Admin')->count() <= 1) {
                    return back()->with('error', 'Harus ada minimal satu Super Admin di sistem.')->withInput();
                }
            }

            $user->update($data);
            if ($request->filled('password') && (int) $user->id !== (int) Auth::id()) {
                $this->wajibGantiSandi($user);
            }
            $rolesLama = $user->getRoleNames()->all();
            $user->syncRoles($rolesBaru);
            Aktivitas::peran($user, $rolesLama, array_values($rolesBaru));
            
            return redirect()->route('admin.users.index')->with('success', 'User berhasil diperbarui.');

        } catch (\Exception $e) {
             Log::error('Gagal update user: ' . $e->getMessage());
             return back()->with('error', 'Gagal memperbarui pengguna. Silakan coba lagi.')->withInput();
        }
    }

    public function destroy($id)
    {
        if ($id == 1) return back()->with('error', 'Super Admin Utama tidak bisa dihapus.');
        if ((int) $id === (int) Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        $user = User::findOrFail($id);
        if ($user->hasRole('Super Admin') && User::role('Super Admin')->count() <= 1) {
            return back()->with('error', 'Harus ada minimal satu Super Admin di sistem.');
        }
        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'User dihapus.');
    }

    /**
     * Memulai Mode Menyamar
     */
    public function impersonate($id)
    {
        $targetUser = User::findOrFail($id);

        // Keamanan: Tidak bisa menyamar jadi diri sendiri atau sesama Super Admin
        if ($id == Auth::id() || $targetUser->hasRole('Super Admin')) {
            return back()->with('error', 'Tidak bisa menyamar sebagai Super Admin lain atau diri sendiri.');
        }

        Aktivitas::catat('menyamar', 'Pengguna', 'Mulai memakai akun '.$targetUser->name);

        // Simpan ID asli (Super Admin) ke dalam session
        session()->put('impersonate_by', Auth::id());

        // Login paksa sebagai target (ID sesi diganti untuk mencegah session fixation)
        Aktivitas::diam(fn () => Auth::loginUsingId($id));
        session()->regenerate();
        \App\Support\Wilayah::reset();

        return redirect()->route('admin.dashboard')->with('success', 'Mode Menyamar Aktif: Anda sekarang beroperasi sebagai ' . $targetUser->name);
    }

    /**
     * Menghentikan Mode Menyamar dan kembali ke Super Admin
     */
    public function stopImpersonate()
    {
        // Cek apakah user sedang dalam mode menyamar
        if (session()->has('impersonate_by')) {
            $disamar = Auth::user()?->name;
            $originalUserId = session()->pull('impersonate_by');
            
            // Login kembali sebagai Super Admin
            Aktivitas::diam(fn () => Auth::loginUsingId($originalUserId));
            Aktivitas::catat('menyamar', 'Pengguna', 'Selesai memakai akun '.$disamar);
            session()->regenerate();
            \App\Support\Wilayah::reset();
            
            return redirect()->route('admin.users.index')->with('success', 'Penyamaran dihentikan. Anda telah kembali sebagai admin.');
        }

        return redirect()->route('admin.dashboard');
    }

    /**
     * Akun pengurus wadah wajib tahu wadah dan unitnya: jenis wadah untuk semua jenjang,
     * klasis untuk Pengurus Wadah Klasis, jemaat untuk Pengurus Wadah Jemaat.
     */
    private function periksaPengurusWadah(Request $request): void
    {
        $peran = (array) $request->roles;
        if (! array_intersect($peran, \App\Support\Akses::PENGURUS_WADAH)) {
            return;
        }
        $galat = [];
        if (! $request->filled('jenis_wadah_id')) {
            $galat['jenis_wadah_id'] = 'Pilih wadah kategorial yang diurus akun ini.';
        }
        if (in_array('Pengurus Wadah Klasis', $peran, true) && ! $request->filled('klasis_id')) {
            $galat['klasis_id'] = 'Pengurus Wadah Klasis wajib dihubungkan ke klasisnya.';
        }
        if (in_array('Pengurus Wadah Jemaat', $peran, true) && ! $request->filled('jemaat_id')) {
            $galat['jemaat_id'] = 'Pengurus Wadah Jemaat wajib dihubungkan ke jemaatnya.';
        }
        if ($galat) {
            throw \Illuminate\Validation\ValidationException::withMessages($galat);
        }
    }

    /** Kata sandi yang ditetapkan Super Admin hanya sementara: pemilik akun menggantinya saat masuk. */
    private function wajibGantiSandi(User $user): void
    {
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'wajib_ganti_sandi')) {
            $user->forceFill(['wajib_ganti_sandi' => true])->save();
        }
    }

    /** Klasis selalu mengikuti jemaat yang dipilih agar penugasan wilayah tidak bertentangan. */
    private function rapikanWilayah(Request $request): void
    {
        if ($request->filled('jemaat_id')) {
            $klasis = Jemaat::whereKey($request->jemaat_id)->value('klasis_id');
            if ($klasis) {
                $request->merge(['klasis_id' => $klasis]);
            }
        }
    }
}
