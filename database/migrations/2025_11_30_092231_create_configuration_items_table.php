<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('configuration_items', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Relasi ke asset dari aplikasi Arise
            $table->unsignedBigInteger('asset_id')
                ->index()
                ->comment('ID asset dari aplikasi Arise');

            // Relasi ke dinas dari aplikasi Arise
            $table->unsignedBigInteger('dinas_id')
                ->nullable()
                ->index()
                ->comment('ID dinas dari aplikasi Arise');

            // STATUS CI
            $table->enum('status', ['active', 'standby', 'maintenance', 'retired'])
                ->default('active')
                ->comment('Status CI di CMDB');

            // Informasi teknis tambahan (manual input)
            $table->string('name')->nullable();
            $table->string('hostname')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('mac_address')->nullable();


            // OS Information
            $table->enum('os_type', ['windows', 'linux', 'other'])->nullable();
            $table->string('os_version')->nullable();

            // Spesifikasi aset (jika berlaku)
            $table->string('cpu')->nullable();
            $table->integer('ram_gb')->nullable();
            $table->integer('storage_gb')->nullable();

            // Catatan teknis tambahan
            $table->text('notes')->nullable();

            // Metadata
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();


            // Ci relation
            //   $table->foreignId('asset_parent_id')->nullable()->constrained('asset_barang')->onDelete('set null');
            $table->boolean('is_parent')->default(false);
            $table->boolean('is_child')->default(false);

            $table->timestamps();

            // Indexes
            $table->index(['status', 'asset_id']);
            $table->index('created_by');
            $table->index('updated_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configuration_items');
    }
};
