<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_update_media', function (Blueprint $table) {
            $table->bigIncrements('id_media');
            $table->foreignId('update_id')->constrained('vendor_progress_updates', 'id_update')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users', 'id_user')->restrictOnDelete();

            $table->string('nama_file', 255);
            $table->string('path_file', 500);
            $table->string('tipe_file', 100);
            $table->bigInteger('ukuran_file')->nullable();
            $table->string('keterangan', 255)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('update_id');
            $table->index('uploaded_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_update_media');
    }
};
