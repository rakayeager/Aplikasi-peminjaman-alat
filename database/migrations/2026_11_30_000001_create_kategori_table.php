<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('kategori')) {
            Schema::create('kategori', function (Blueprint $table) {
                $table->increments('id_kategori');
                $table->string('nama_kategori', 50)->unique();
                $table->string('deskripsi', 255)->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('kategori');
    }
};
