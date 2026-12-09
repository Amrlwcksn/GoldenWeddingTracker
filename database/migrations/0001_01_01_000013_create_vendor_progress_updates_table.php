<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_progress_updates', function (Blueprint $table) {
            $table->bigIncrements('id_update');
            $table->foreignId('project_vendor_id')->constrained('project_vendors', 'id_project_vendor')->restrictOnDelete();

            $table->foreignId('created_by')->constrained('users', 'id_user')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();

            $table->string('judul_update', 150);
            $table->text('deskripsi')->nullable();

            $table->decimal('progress_lama', 5, 2)->nullable();
            $table->decimal('progress_baru', 5, 2);
            $table->foreignId('status_pekerjaan_id')->constrained('work_statuses', 'id_status')->restrictOnDelete();

            $table->boolean('is_visible')->default(true);
            $table->text('catatan_internal')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_vendor_id', 'created_at'], 'progress_updates_assignment_date_idx');
            $table->index('is_visible');
            $table->index('status_pekerjaan_id');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_progress_updates');
    }
};
