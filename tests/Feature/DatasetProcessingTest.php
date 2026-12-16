<?php

namespace Tests\Feature;

use App\Models\JobImpor;
use App\Models\Prediction;
use App\Services\DatasetReader;
use App\Services\XlsxWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DatasetProcessingTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'tgl_sandar,tgl_pib,jenis_barang,kode_importir,pelayaran,pelabuhan,jumlah_kontainer,jenis_kontainer';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('emkl.ml_mode', 'demo');
    }

    public function test_upload_csv_valid_menyimpan_job_dan_prediksi_demo(): void
    {
        $csv = self::HEADER."\n"
            .'2026-01-01,2026-01-05,Elektronik,IMP001,Pelayaran A,Tanjung Priok,2,20ft'."\n";

        $response = $this->post(route('dataset.store'), [
            'dataset' => UploadedFile::fake()->createWithContent('dataset.csv', $csv),
            'algorithm' => 'random_forest',
            'sumber_data' => 'demo',
        ]);

        $response->assertRedirect(route('dashboard.index'));
        $this->assertDatabaseCount('jobs_impor', 1);
        $this->assertDatabaseCount('predictions', 1);
        $this->assertDatabaseHas('jobs_impor', [
            'status_data' => 'demo',
            'sumber_data' => 'demo',
            'status_validasi' => 'valid',
            'jeda_sandar_pib' => 4,
            'hari_pib' => 5,
            'bulan_pib' => 1,
        ]);
        $this->assertDatabaseHas('predictions', [
            'algorithm' => 'random_forest',
            'model_version' => 'DEMO',
        ]);
    }

    public function test_baris_invalid_dilaporkan_tanpa_menyimpan_prediksi(): void
    {
        $csv = self::HEADER."\n"
            .'2026-01-01,2026-01-05,Elektronik,IMP001,Pelayaran A,Tanjung Priok,2,20ft'."\n"
            .'tidak-tanggal,2026-01-05,Elektronik,IMP002,Pelayaran A,Tanjung Priok,2,20ft'."\n";

        $response = $this->post(route('dataset.store'), [
            'dataset' => UploadedFile::fake()->createWithContent('dataset.csv', $csv),
            'algorithm' => 'xgboost',
            'sumber_data' => 'actual',
        ]);

        $response->assertRedirect(route('dashboard.index'));
        $response->assertSessionHas('detailDataset.invalid', 1);
        $this->assertDatabaseCount('jobs_impor', 1);
        $this->assertDatabaseCount('predictions', 1);
        $this->assertDatabaseHas('jobs_impor', ['status_data' => 'actual']);
    }

    public function test_format_file_salah_ditolak(): void
    {
        $response = $this->post(route('dataset.store'), [
            'dataset' => UploadedFile::fake()->create('dataset.pdf', 10),
            'algorithm' => 'random_forest',
            'sumber_data' => 'demo',
        ]);

        $response->assertSessionHasErrors('dataset');
        $this->assertDatabaseCount('jobs_impor', 0);
    }

    public function test_input_manual_menyimpan_prediksi_demo(): void
    {
        $response = $this->post(route('input-job.store'), [
            'id_job_asli' => 'JOB-ASLI-001',
            'tgl_sandar' => '2026-02-10',
            'tgl_pib' => '2026-02-14',
            'jenis_barang' => 'Mesin',
            'kode_importir' => 'IMP900',
            'pelayaran' => 'Pelayaran B',
            'pelabuhan' => 'Tanjung Perak',
            'jumlah_kontainer' => 3,
            'jenis_kontainer' => '40ft',
            'algorithm' => 'xgboost',
            'sumber_data' => 'demo',
        ]);

        $response->assertRedirectContains(route('hasil-prediksi.index'));
        $this->assertDatabaseHas('jobs_impor', [
            'id_job_asli' => 'JOB-ASLI-001',
            'jeda_sandar_pib' => 4,
            'status_data' => 'demo',
            'status_validasi' => 'valid',
        ]);
        $job = JobImpor::first();
        $this->assertNotNull($job->kode_job_sistem);
        $this->assertNotSame('JOB-ASLI-001', $job->kode_job_sistem);
        $this->assertDatabaseHas('predictions', ['algorithm' => 'xgboost', 'model_version' => 'DEMO']);
    }

    public function test_preview_upload_menampilkan_hasil_validasi(): void
    {
        $csv = self::HEADER."\n"
            .'2026-01-01,2026-01-05,Elektronik,IMP001,Pelayaran A,Tanjung Priok,2,20ft'."\n"
            .'2026-01-01,2025-12-01,Elektronik,IMP002,Pelayaran A,Tanjung Priok,2,20ft'."\n";

        $response = $this->post(route('dataset.preview'), [
            'dataset' => UploadedFile::fake()->createWithContent('dataset.csv', $csv),
            'algorithm' => 'random_forest',
            'sumber_data' => 'menunggu_verifikasi',
        ]);

        $response->assertOk();
        $response->assertSee('Preview Upload Dataset');
        $response->assertSee('Tgl PIB tidak boleh sebelum Tgl Sandar');
        $this->assertDatabaseCount('jobs_impor', 0);
    }

    public function test_filter_dan_ekspor_csv_tersedia(): void
    {
        $jobPertama = JobImpor::factory()->create(['id_job' => 'IMP-CARI-001', 'id_job_asli' => 'JOB-CARI-001', 'kode_job_sistem' => 'SYS-001']);
        $jobKedua = JobImpor::factory()->create(['id_job' => 'IMP-LAIN-002', 'id_job_asli' => 'JOB-LAIN-002', 'kode_job_sistem' => 'SYS-002']);
        $this->simpanPrediksi($jobPertama);
        $this->simpanPrediksi($jobKedua);

        $this->get(route('dashboard.index', ['cari' => 'JOB-CARI']))
            ->assertOk()
            ->assertSee('JOB-CARI-001')
            ->assertDontSee('JOB-LAIN-002');

        $respons = $this->get(route('ekspor.index'));
        $respons->assertOk();
        $respons->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $isi = $respons->streamedContent();
        $this->assertStringContainsString('ID Job Asli', $isi);
        $this->assertStringContainsString('Kode Job Sistem', $isi);
    }

    public function test_halaman_detail_menampilkan_label_demo(): void
    {
        $job = JobImpor::factory()->create(['id_job' => 'IMP-DETAIL-001', 'id_job_asli' => 'JOB-DETAIL-001', 'kode_job_sistem' => 'SYS-DETAIL-001']);
        $prediksi = $this->simpanPrediksi($job);

        $this->get(route('hasil-prediksi.index', ['prediction' => $prediksi->id]))
            ->assertOk()
            ->assertSee('JOB-DETAIL-001')
            ->assertSee('DEMO');
    }

    public function test_template_xlsx_dapat_dibaca_kembali(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'uji-template-'.uniqid().'.xlsx';

        app(XlsxWriter::class)->writeTemplate($path);
        $baris = app(DatasetReader::class)->read($path, 'xlsx');
        unlink($path);

        $this->assertSame(['id_job_asli', 'tgl_sandar', 'tgl_pib', 'jenis_barang', 'kode_importir', 'pelayaran', 'pelabuhan', 'jumlah_kontainer', 'jenis_kontainer'], $baris[0]);
        $this->assertSame('JOB-001', $baris[1][0]);
    }

    private function simpanPrediksi(JobImpor $job): Prediction
    {
        return $job->predictions()->create([
            'algorithm' => 'random_forest',
            'probability' => 0,
            'predicted_class' => false,
            'threshold' => 0,
            'model_version' => 'DEMO',
        ]);
    }
}
