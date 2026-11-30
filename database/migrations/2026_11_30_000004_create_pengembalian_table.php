<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('pengembalian')) {
            Schema::create('pengembalian', function (Blueprint $table) {
                $table->increments('id_pengembalian');
                $table->unsignedInteger('id_peminjaman')->unique();
                $table->unsignedInteger('id_petugas');
                $table->date('tgl_kembali');
                $table->enum('kondisi_kembali', ['baik', 'rusak ringan', 'rusak berat'])->default('baik');
                $table->integer('hari_terlambat')->default(0);
                $table->decimal('denda', 10, 2)->default(0.00);
                $table->string('catatan', 255)->nullable();

                $table->foreign('id_peminjaman')->references('id_peminjaman')->on('peminjaman')->onUpdate('cascade')->onDelete('restrict');
                $table->foreign('id_petugas')->references('id_user')->on('users')->onUpdate('cascade')->onDelete('restrict');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('pengembalian');
    }
};
