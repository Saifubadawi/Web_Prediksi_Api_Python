<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs_impor', function (Blueprint $table): void {
            $table->string('id_job_asli', 100)->nullable()->after('id');
            $table->string('kode_job_sistem', 50)->nullable()->after('id_job_asli');
            $table->string('status_data', 30)->default('menunggu_verifikasi')->after('sumber_data');
            $table->string('status_validasi', 20)->default('valid')->after('status_data');
            $table->text('catatan_validasi')->nullable()->after('status_validasi');
            $table->string('sumber_dokumen', 255)->nullable()->after('catatan_validasi');
            $table->foreignId('uploaded_by')->nullable()->after('sumber_dokumen')->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at')->nullable()->after('uploaded_by');
        });

        DB::table('jobs_impor')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                $idJobAsli = null;
                $kodeJobSistem = $row->id_job;
                $isGenerated = is_string($row->id_job) && preg_match('/^IMP-\d{8}-[A-Z0-9]+$/', $row->id_job) === 1;
                if (! $isGenerated && filled($row->id_job)) {
                    $idJobAsli = $row->id_job;
                }

                $statusData = $row->sumber_data === 'demo' ? 'demo' : 'actual';
                $statusValidasi = 'valid';

                DB::table('jobs_impor')->where('id', $row->id)->update([
                    'id_job_asli' => $idJobAsli,
                    'kode_job_sistem' => $kodeJobSistem,
                    'status_data' => $statusData,
                    'status_validasi' => $statusValidasi,
                    'uploaded_at' => $row->created_at,
                ]);
            }
        });

        Schema::table('jobs_impor', function (Blueprint $table): void {
            $table->unique('kode_job_sistem');
            $table->index('id_job_asli');
            $table->index('status_data');
            $table->index('status_validasi');
        });
    }

    public function down(): void
    {
        Schema::table('jobs_impor', function (Blueprint $table): void {
            $table->dropUnique(['kode_job_sistem']);
            $table->dropIndex(['id_job_asli']);
            $table->dropIndex(['status_data']);
            $table->dropIndex(['status_validasi']);
            $table->dropConstrainedForeignId('uploaded_by');
            $table->dropColumn([
                'id_job_asli',
                'kode_job_sistem',
                'status_data',
                'status_validasi',
                'catatan_validasi',
                'sumber_dokumen',
                'uploaded_at',
            ]);
        });
    }
};
