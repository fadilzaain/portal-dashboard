<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengumuman pembaruan yang ditulis admin lewat halaman "Kelola Pembaruan"
        Schema::create('pembaruan', function (Blueprint $table) {
            $table->id();
            $table->string('versi', 20);
            $table->string('judul', 120);
            $table->json('butir'); // daftar [{jenis, teks}]
            $table->timestamp('diterbitkan_pada')->useCurrent();
        });

        Schema::table('users', function (Blueprint $table) {
            // Pengumuman terakhir yang sudah dibuka user lewat lonceng. Kosong = belum pernah membuka.
            $table->unsignedBigInteger('pembaruan_dilihat_id')->nullable()->after('wajib_ganti_password');
        });

        // Sisa dari rancangan awal (kalau migrasinya sempat dijalankan)
        if (Schema::hasColumn('users', 'pembaruan_dilihat')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('pembaruan_dilihat');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('pembaruan_dilihat_id');
        });

        Schema::dropIfExists('pembaruan');
    }
};