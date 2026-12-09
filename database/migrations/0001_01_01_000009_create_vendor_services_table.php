<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_services', function (Blueprint $table) {
            $table->bigIncrements('id_vendor_service');
            $table->foreignId('vendor_id')->constrained('vendors', 'id_vendor')->restrictOnDelete();
            $table->foreignId('kategori_vendor_id')->constrained('vendor_categories', 'id_kategori_vendor')->restrictOnDelete();
            $table->string('nama_layanan', 150);
            $table->text('deskripsi_layanan')->nullable();
            $table->decimal('harga_dasar', 15, 2)->nullable();
            $table->string('satuan', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['vendor_id', 'kategori_vendor_id'], 'vendor_services_vendor_category_idx');
            $table->unique(['vendor_id', 'kategori_vendor_id', 'nama_layanan'], 'vendor_services_unique_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_services');
    }
};
