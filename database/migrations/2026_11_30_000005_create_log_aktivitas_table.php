<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('log_aktivitas')) {
            Schema::create('log_aktivitas', function (Blueprint $table) {
                $table->increments('id_log');
                $table->unsignedInteger('id_user')->nullable();
                $table->string('aktivitas', 100);
                $table->text('keterangan')->nullable();
                $table->timestamp('waktu')->useCurrent()->index();

                $table->foreign('id_user')->references('id_user')->on('users')->onUpdate('cascade')->onDelete('set null');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
