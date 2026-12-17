<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modul basis data jemaat sesuai Tata Gereja GPI Papua (Sidang Sinode X 2022):
 *  - PK 1  Penggembalaan & Disiplin Gereja (jurnal penggembalaan + register disiplin)
 *  - PP 1 Pasal 22-23  Sektor & Unit Pelayanan
 *  - PK 5  Pemilihan Penatua & Diaken (DPT, calon, hasil)
 *
 * Hanya menambah tabel/kolom baru (aman untuk basis data live); down() tidak menghapus data.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jurnal_pelayanans')) {
            Schema::table('jurnal_pelayanans', function (Blueprint $table) {
                if (! Schema::hasColumn('jurnal_pelayanans', 'anggota_jemaat_id')) {
                    $table->unsignedBigInteger('anggota_jemaat_id')->nullable()->index();
                }
                if (! Schema::hasColumn('jurnal_pelayanans', 'rahasia')) {
                    $table->boolean('rahasia')->default(false);
                }
            });
        }

        if (! Schema::hasTable('disiplin_gereja')) {
            Schema::create('disiplin_gereja', function (Blueprint $table) {
                $table->id();
                $table->string('subjek', 10)->default('anggota'); // anggota | pegawai
                $table->unsignedBigInteger('anggota_jemaat_id')->nullable()->index();
                $table->unsignedBigInteger('pegawai_id')->nullable()->index();
                $table->unsignedBigInteger('jemaat_id')->nullable()->index();
                $table->unsignedBigInteger('klasis_id')->nullable()->index();
                $table->string('nama', 150);
                $table->string('pelanggaran', 30);
                $table->json('bentuk');
                $table->date('didengar_pada')->nullable();
                $table->date('tanggal_keputusan');
                $table->string('nomor_keputusan', 100)->nullable();
                $table->date('mulai');
                $table->date('selesai');
                $table->unsignedTinyInteger('diperpanjang')->default(0);
                $table->string('status', 30)->index();
                $table->text('pertimbangan')->nullable();
                $table->unsignedBigInteger('dibuat_oleh')->nullable();
                $table->json('riwayat')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sektor_unit')) {
            Schema::create('sektor_unit', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('jemaat_id')->index();
                $table->string('jenis', 10)->default('sektor'); // sektor | unit
                $table->unsignedBigInteger('induk_id')->nullable()->index();
                $table->string('nama', 50);
                $table->unsignedBigInteger('koordinator_id')->nullable();
                $table->date('rapat_terakhir')->nullable();
                $table->string('keterangan', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pemilihan_majelis')) {
            Schema::create('pemilihan_majelis', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('jemaat_id')->index();
                $table->unsignedBigInteger('klasis_id')->nullable()->index();
                $table->unsignedSmallInteger('tahun')->index();
                $table->string('tahap', 20)->default('dps');
                $table->unsignedSmallInteger('kuota_penatua')->default(0);
                $table->unsignedSmallInteger('kuota_diaken')->default(0);
                $table->date('dps_diumumkan')->nullable();
                $table->date('dpt_ditetapkan')->nullable();
                $table->date('dpt_disahkan')->nullable();
                $table->unsignedBigInteger('dpt_disahkan_oleh')->nullable();
                $table->date('panitia_dilantik')->nullable();
                $table->date('calon_diumumkan')->nullable();
                $table->date('tanggal_pemilihan')->nullable();
                $table->string('tempat_pemilihan', 150)->nullable();
                $table->date('tanggal_pentahbisan')->nullable();
                $table->json('panitia')->nullable();
                $table->unsignedInteger('surat_suara_sah')->nullable();
                $table->unsignedInteger('surat_suara_batal')->nullable();
                $table->text('catatan')->nullable();
                $table->json('riwayat')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pemilihan_pemilih')) {
            Schema::create('pemilihan_pemilih', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pemilihan_id')->index();
                $table->unsignedBigInteger('anggota_jemaat_id')->index();
                $table->string('nama', 150);
                $table->string('sektor', 50)->nullable();
                $table->boolean('memenuhi')->default(true);
                $table->string('alasan', 255)->nullable();
                $table->boolean('hadir')->default(false);
                $table->timestamps();
                $table->unique(['pemilihan_id', 'anggota_jemaat_id']);
            });
        }

        if (! Schema::hasTable('pemilihan_calon')) {
            Schema::create('pemilihan_calon', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pemilihan_id')->index();
                $table->unsignedBigInteger('anggota_jemaat_id')->index();
                $table->string('nama', 150);
                $table->string('jabatan', 10); // Penatua | Diaken
                $table->string('sektor', 50)->nullable();
                $table->unsignedSmallInteger('jumlah_pengusul')->default(0);
                $table->boolean('bersedia')->default(false);
                $table->boolean('orientasi')->default(false);
                $table->string('status', 20)->default('diajukan');
                $table->string('alasan', 255)->nullable();
                $table->unsignedInteger('suara')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Sengaja kosong: data pelayanan tidak boleh hilang saat rollback.
    }
};
