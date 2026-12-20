<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Melengkapi modul wadah kategorial:
 *  - jenis_wadah_kategorial: nama lengkap, batas jenis kelamin (PERWATA = P, PERPRI = L), urutan, status aktif.
 *    Sebelumnya batas jenis kelamin ditebak dari nama wadah.
 *  - wadah_kategorial_kegiatan: laporan pelaksanaan kegiatan (terkait program kerja bila ada).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_wadah_kategorial', function (Blueprint $table) {
            $table->string('nama_lengkap', 150)->nullable()->after('nama_wadah');
            $table->enum('jenis_kelamin', ['Laki-laki', 'Perempuan'])->nullable()->after('rentang_usia_max');
            $table->unsignedSmallInteger('urutan')->default(0)->after('jenis_kelamin');
            $table->boolean('aktif')->default(true)->after('urutan');
        });

        $bawaan = [
            'PAR'       => ['Persekutuan Anak dan Remaja', null, 1],
            'PP'        => ['Persekutuan Pemuda', null, 2],
            'PERWATA'   => ['Persekutuan Wanita', 'Perempuan', 3],
            'PERPRI'    => ['Persekutuan Pria', 'Laki-laki', 4],
            'PERLANSIA' => ['Persekutuan Lanjut Usia', null, 5],
        ];
        foreach ($bawaan as $nama => [$lengkap, $jk, $urut]) {
            DB::table('jenis_wadah_kategorial')->whereRaw('UPPER(nama_wadah) = ?', [$nama])
                ->update(['nama_lengkap' => $lengkap, 'jenis_kelamin' => $jk, 'urutan' => $urut]);
        }

        Schema::create('wadah_kategorial_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_wadah_id')->constrained('jenis_wadah_kategorial');
            $table->enum('tingkat', ['sinode', 'klasis', 'jemaat']);
            $table->foreignId('klasis_id')->nullable()->constrained('klasis')->nullOnDelete();
            $table->foreignId('jemaat_id')->nullable()->constrained('jemaat')->nullOnDelete();
            $table->foreignId('program_kerja_id')->nullable()->constrained('wadah_kategorial_program_kerja')->nullOnDelete();
            $table->string('nama_kegiatan', 200);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->string('tempat', 200)->nullable();
            $table->unsignedInteger('jumlah_peserta')->nullable();
            $table->text('ringkasan')->nullable();
            $table->string('dokumen_path')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['jenis_wadah_id', 'tanggal_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wadah_kategorial_kegiatan');
        Schema::table('jenis_wadah_kategorial', function (Blueprint $table) {
            $table->dropColumn(['nama_lengkap', 'jenis_kelamin', 'urutan', 'aktif']);
        });
    }
};
