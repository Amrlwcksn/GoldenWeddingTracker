<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->bigIncrements('id_vendor');
            $table->string('nama_vendor', 150);
            $table->string('nama_kontak', 100)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('telepon', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->text('deskripsi')->nullable();

            $table->string('nama_bank', 100)->nullable();
            $table->string('nomor_rekening', 50)->nullable();
            $table->string('atas_nama', 100)->nullable();
            $table->string('npwp', 30)->nullable();

            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('nama_vendor');
            $table->index('status_aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
