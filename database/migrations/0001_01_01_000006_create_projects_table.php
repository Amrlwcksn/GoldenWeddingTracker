<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->bigIncrements('id_project');
            $table->string('kode_project', 30)->unique();
            $table->foreignId('client_id')->constrained('clients', 'id_client')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users', 'id_user')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->foreignId('status_id')->constrained('project_statuses', 'id_status')->restrictOnDelete();

            $table->string('nama_project', 150);
            $table->string('jenis_acara', 50)->nullable();
            $table->date('tanggal_acara');
            $table->time('waktu_mulai')->nullable();
            $table->time('waktu_selesai')->nullable();
            $table->text('lokasi_acara')->nullable();

            $table->integer('jumlah_tamu')->nullable();
            $table->decimal('budget', 15, 2)->nullable();
            $table->text('catatan_internal')->nullable();
            $table->text('catatan_client')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['client_id', 'tanggal_acara'], 'projects_client_date_idx');
            $table->index('status_id');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
