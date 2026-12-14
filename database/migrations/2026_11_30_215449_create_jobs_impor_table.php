<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs_impor', function (Blueprint $table) {
            $table->id();
            $table->string('id_job', 50)->unique();
            $table->date('tgl_sandar');
            $table->date('tgl_pib');
            $table->string('jenis_barang', 150);
            $table->string('kode_importir', 100);
            $table->string('pelayaran', 150);
            $table->string('pelabuhan', 150);
            $table->unsignedInteger('jumlah_kontainer');
            $table->string('jenis_kontainer', 100);
            $table->integer('jeda_sandar_pib');
            $table->unsignedTinyInteger('hari_pib');
            $table->unsignedTinyInteger('bulan_pib');
            $table->string('sumber_data', 20)->default('actual');
            $table->timestamps();

            $table->index('sumber_data');
            $table->index('tgl_pib');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs_impor');
    }
};
