<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('peminjaman')) {
            Schema::create('peminjaman', function (Blueprint $table) {
                $table->increments('id_peminjaman');
                $table->unsignedInteger('id_user');
                $table->unsignedInteger('id_alat');
                $table->unsignedInteger('id_petugas')->nullable();
                $table->integer('jumlah')->default(1);
                $table->dateTime('tgl_pengajuan')->useCurrent();
                $table->date('tgl_pinjam');
                $table->date('tgl_kembali_rencana');
                $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'])->default('menunggu')->index();
                $table->string('catatan', 255)->nullable();

                $table->foreign('id_user')->references('id_user')->on('users')->onUpdate('cascade')->onDelete('restrict');
                $table->foreign('id_alat')->references('id_alat')->on('alat')->onUpdate('cascade')->onDelete('restrict');
                $table->foreign('id_petugas')->references('id_user')->on('users')->onUpdate('cascade')->onDelete('set null');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('peminjaman');
    }
};
