<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->increments('id_user');
                $table->string('nama_lengkap', 100);
                $table->string('username', 50)->unique();
                $table->string('password', 255);
                $table->enum('role', ['admin', 'petugas', 'peminjam'])->default('peminjam');
                $table->string('no_telp', 15)->nullable();
                $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('users');
    }
};
