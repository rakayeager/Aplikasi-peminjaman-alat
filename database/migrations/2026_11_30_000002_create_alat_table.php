<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('alat')) {
            Schema::create('alat', function (Blueprint $table) {
                $table->increments('id_alat');
                $table->unsignedInteger('id_kategori');
                $table->string('kode_alat', 20)->unique();
                $table->string('barcode', 30)->nullable()->unique();
                $table->string('nama_alat', 100)->index();
                $table->integer('stok')->default(0);
                $table->enum('kondisi', ['baik', 'rusak ringan', 'rusak berat'])->default('baik');
                $table->string('keterangan', 255)->nullable();

                $table->foreign('id_kategori')->references('id_kategori')->on('kategori')->onUpdate('cascade')->onDelete('restrict');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('alat');
    }
};
