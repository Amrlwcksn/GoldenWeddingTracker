<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->bigIncrements('id_client');
            $table->foreignId('user_id')->unique()->constrained('users', 'id_user')->restrictOnDelete();
            $table->foreignId('alamat_id')->nullable()->constrained('alamat', 'id_alamat')->nullOnDelete();
            $table->string('nama_lengkap', 100);
            $table->string('nama_pasangan', 100)->nullable();
            $table->string('jenis_kelamin', 20)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('alamat_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
