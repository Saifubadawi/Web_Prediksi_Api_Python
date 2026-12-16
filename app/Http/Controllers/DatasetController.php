<?php

namespace App\Http\Controllers;

use App\Actions\SimpanPrediksi;
use App\Http\Requests\ProsesDatasetRequest;
use App\Models\JobImpor;
use App\Services\DatasetReader;
use App\Services\DatasetValidator;
use App\Services\XlsxWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatasetController extends Controller
{
    public function __construct(
        private DatasetReader $reader,
        private DatasetValidator $validator,
        private SimpanPrediksi $simpanPrediksi,
    ) {}

    public function preview(ProsesDatasetRequest $request): View|RedirectResponse
    {
        $file = $request->file('dataset');
        $algorithm = $request->string('algorithm')->toString();
        $statusData = $request->string('sumber_data')->toString();
        $mapping = (array) $request->input('mapping', []);

        try {
            $baris = $this->reader->read($file->getRealPath(), $file->getClientOriginalExtension());
            $existing = JobImpor::query()->whereNotNull('id_job_asli')->pluck('id_job_asli')->all();
            $hasil = $this->validator->validate($baris, $mapping, $existing);
        } catch (\RuntimeException $exception) {
            Log::warning('Gagal membaca dataset upload.', ['error' => $exception->getMessage()]);

            return redirect()->route('dashboard.index')->with('peringatan', $exception->getMessage());
        }

        $token = Str::uuid()->toString();
        $storedPath = $file->storeAs('uploads/dataset-preview', $token.'.'.$file->getClientOriginalExtension());
        Storage::put('uploads/dataset-preview/'.$token.'.json', json_encode([
            'path' => $storedPath,
            'extension' => strtolower($file->getClientOriginalExtension()),
            'original_name' => $file->getClientOriginalName(),
            'algorithm' => $algorithm,
            'sumber_data' => $statusData,
            'mapping' => $hasil['mapping'],
            'uploaded_by' => $request->user()?->id,
        ], JSON_UNESCAPED_UNICODE));

        return view('dashboard.preview-upload', [
            'title' => 'Preview Upload Dataset',
            'subtitle' => 'Periksa hasil validasi sebelum data disimpan.',
            'hasil' => $hasil,
            'algorithm' => $algorithm,
            'statusData' => $statusData,
            'token' => $token,
            'originalName' => $file->getClientOriginalName(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Mode commit dari preview
        if ($request->filled('preview_token')) {
            $validated = $request->validate([
                'preview_token' => ['required', 'string'],
                'algorithm' => ['required', 'in:random_forest,xgboost'],
                'sumber_data' => ['required', 'in:actual,demo,menunggu_verifikasi'],
            ]);

            $metaPath = 'uploads/dataset-preview/'.$validated['preview_token'].'.json';
            if (! Storage::exists($metaPath)) {
                return redirect()->route('dashboard.index')->with('peringatan', 'Sesi preview tidak ditemukan atau sudah kedaluwarsa. Unggah ulang file.');
            }

            $meta = json_decode((string) Storage::get($metaPath), true);
            if (! is_array($meta) || empty($meta['path']) || ! Storage::exists($meta['path'])) {
                return redirect()->route('dashboard.index')->with('peringatan', 'File preview tidak ditemukan. Unggah ulang file.');
            }

            $fullPath = Storage::path($meta['path']);

            try {
                $baris = $this->reader->read($fullPath, (string) $meta['extension']);
                $existing = JobImpor::query()->whereNotNull('id_job_asli')->pluck('id_job_asli')->all();
                $hasil = $this->validator->validate($baris, (array) ($meta['mapping'] ?? []), $existing);
            } catch (\RuntimeException $exception) {
                Log::warning('Gagal membaca dataset saat commit.', ['error' => $exception->getMessage()]);

                return redirect()->route('dashboard.index')->with('peringatan', $exception->getMessage());
            }

            $result = $this->simpanHasilValid($hasil, $validated['algorithm'], $validated['sumber_data'], (string) ($meta['original_name'] ?? 'upload'), $request->user()?->id);
            Storage::delete([$meta['path'], $metaPath]);

            return redirect()->route('dashboard.index')->with($result);
        }

        // Mode langsung (fallback): upload + sumber_data + algorithm
        $validated = $request->validate([
            'dataset' => ['required', 'file', 'mimes:csv,txt,xlsx', 'extensions:csv,xlsx', 'max:'.config('emkl.ukuran_maksimal_kb')],
            'algorithm' => ['required', 'in:random_forest,xgboost'],
            'sumber_data' => ['required', 'in:actual,demo,menunggu_verifikasi'],
            'mapping' => ['nullable', 'array'],
        ]);

        $file = $request->file('dataset');
        try {
            $baris = $this->reader->read($file->getRealPath(), $file->getClientOriginalExtension());
            $existing = JobImpor::query()->whereNotNull('id_job_asli')->pluck('id_job_asli')->all();
            $hasil = $this->validator->validate($baris, (array) $request->input('mapping', []), $existing);
        } catch (\RuntimeException $exception) {
            Log::warning('Gagal membaca dataset upload.', ['error' => $exception->getMessage()]);

            return redirect()->route('dashboard.index')->with('peringatan', $exception->getMessage());
        }

        $result = $this->simpanHasilValid($hasil, $validated['algorithm'], $validated['sumber_data'], $file->getClientOriginalName(), $request->user()?->id);

        return redirect()->route('dashboard.index')->with($result);
    }

    /**
     * @param  array{total:int,valid:array<int,array<string,mixed>>,errors:array<int,array{baris:int,pesan:string}>,validCount:int,invalidCount:int}  $hasil
     * @return array{status:string,detailDataset:array<string,mixed>}
     */
    private function simpanHasilValid(array $hasil, string $algorithm, string $statusData, string $sumberDokumen, ?int $uploadedBy): array
    {
        $berhasil = 0;
        $gagal = [];

        foreach ($hasil['valid'] as $index => $data) {
            try {
                $this->simpanPrediksi->handle([
                    ...$data,
                    'algorithm' => $algorithm,
                    'status_data' => $statusData,
                    'sumber_dokumen' => $sumberDokumen,
                    'uploaded_by' => $uploadedBy,
                    'uploaded_at' => now(),
                ]);
                $berhasil++;
            } catch (\Throwable $e) {
                Log::error('Gagal menyimpan baris dataset.', [
                    'row_index' => $index,
                    'id_job_asli' => $data['id_job_asli'] ?? null,
                    'error' => $e->getMessage(),
                ]);
                $gagal[] = [
                    'baris' => $index + 2,
                    'pesan' => 'Gagal disimpan: '.$this->pesanErrorSimpan($e),
                ];
            }
        }

        return [
            'status' => "Dataset diproses: {$berhasil} baris tersimpan, ".count($gagal)." gagal simpan, {$hasil['invalidCount']} tidak valid.",
            'detailDataset' => [
                'total' => $hasil['total'],
                'valid' => $hasil['validCount'],
                'invalid' => $hasil['invalidCount'],
                'gagal' => count($gagal),
                'errors' => array_slice(array_merge($hasil['errors'], $gagal), 0, 20),
            ],
        ];
    }

    public function template(XlsxWriter $writer): BinaryFileResponse
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'template-emkl-'.Str::random(8).'.xlsx';
        $writer->writeTemplate($path);

        return response()->download($path, 'template-dataset-emkl.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function pesanErrorSimpan(\Throwable $e): string
    {
        $message = $e->getMessage();
        if (str_contains(strtolower($message), 'duplicate') || str_contains(strtolower($message), 'unique')) {
            return 'data duplikat (ID Job Asli / kode sistem sudah ada).';
        }

        return 'terjadi kesalahan saat menyimpan/prediksi. Cek log aplikasi.';
    }
}
