<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_vendors', function (Blueprint $table) {
            $table->bigIncrements('id_project_vendor');
            $table->foreignId('project_id')->constrained('projects', 'id_project')->restrictOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors', 'id_vendor')->restrictOnDelete();
            $table->foreignId('vendor_service_id')->constrained('vendor_services', 'id_vendor_service')->restrictOnDelete();
            $table->foreignId('status_booking_id')->constrained('booking_statuses', 'id_status')->restrictOnDelete();

            $table->decimal('harga_kesepakatan', 15, 2)->nullable();
            $table->decimal('jumlah_dp', 15, 2)->nullable();
            $table->date('tanggal_booking')->nullable();
            $table->date('tanggal_kesepakatan')->nullable();

            $table->date('target_mulai')->nullable();
            $table->date('target_selesai')->nullable();
            $table->decimal('progress_terkini', 5, 2)->default(0);

            $table->text('catatan_client')->nullable();
            $table->text('catatan_internal')->nullable();

            $table->foreignId('created_by')->constrained('users', 'id_user')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['project_id', 'vendor_service_id'], 'project_vendors_unique_service');
            $table->index('project_id');
            $table->index('vendor_id');
            $table->index('status_booking_id');
            $table->index('target_selesai');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_vendors');
    }
};
