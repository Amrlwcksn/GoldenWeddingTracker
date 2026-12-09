<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_vendor_documents', function (Blueprint $table) {
            $table->bigIncrements('id_document');
            $table->foreignId('project_vendor_id')->constrained('project_vendors', 'id_project_vendor')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users', 'id_user')->restrictOnDelete();
            $table->foreignId('jenis_dokumen_id')->constrained('document_types', 'id_jenis_dokumen')->restrictOnDelete();

            $table->string('nomor_dokumen', 100)->nullable();
            $table->date('tanggal_dokumen')->nullable();
            $table->string('nama_file', 255);
            $table->string('path_file', 500);
            $table->string('tipe_file', 100)->nullable();
            $table->bigInteger('ukuran_file')->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_visible_to_client')->default(true);
            $table->integer('versi')->default(1);
            $table->boolean('is_latest')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_vendor_id', 'jenis_dokumen_id'], 'documents_assignment_type_idx');
            $table->index('is_visible_to_client');
            $table->index('uploaded_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_vendor_documents');
    }
};
