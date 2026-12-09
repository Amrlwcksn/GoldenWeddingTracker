<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_vendor_payments', function (Blueprint $table) {
            $table->bigIncrements('id_payment');
            $table->foreignId('project_vendor_id')->constrained('project_vendors', 'id_project_vendor')->restrictOnDelete();
            $table->integer('termin_ke');
            $table->decimal('jumlah', 15, 2);
            $table->decimal('jumlah_dibayar', 15, 2)->default(0);
            $table->date('tanggal_jatuh_tempo')->nullable();
            $table->date('tanggal_bayar')->nullable();
            $table->string('metode', 50)->nullable();
            $table->foreignId('status_pembayaran_id')->constrained('payment_statuses', 'id_status')->restrictOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('project_vendor_documents', 'id_document')->nullOnDelete();
            $table->text('catatan')->nullable();

            $table->foreignId('created_by')->constrained('users', 'id_user')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['project_vendor_id', 'termin_ke'], 'payments_unique_term');
            $table->index('status_pembayaran_id');
            $table->index('tanggal_jatuh_tempo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_vendor_payments');
    }
};
