<?php

namespace App\Http\Controllers;

use App\Actions\SimpanPrediksi;
use App\Http\Requests\ProsesDatasetRequest;
use App\Services\DatasetReader;
use App\Services\DatasetValidator;
use App\Services\XlsxWriter;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatasetController extends Controller
{
    public function __construct(
        private DatasetReader $reader,
        private DatasetValidator $validator,
        private SimpanPrediksi $simpanPrediksi,
    ) {}

    public function store(ProsesDatasetRequest $request): RedirectResponse
    {
        $file = $request->file('dataset');
        $algorithm = $request->string('algorithm')->toString();

        try {
            $baris = $this->reader->read($file->getRealPath(), $file->getClientOriginalExtension());
            $hasil = $this->validator->validate($baris);
        } catch (\RuntimeException $exception) {
            return redirect()->route('dashboard.index')->with('peringatan', $exception->getMessage());
        }

        $berhasil = 0;
        $gagal = 0;

        foreach ($hasil['valid'] as $data) {
            try {
                $this->simpanPrediksi->handle([...$data, 'algorithm' => $algorithm]);
                $berhasil++;
            } catch (QueryException) {
                $gagal++;
            }
        }

        return redirect()->route('dashboard.index')->with([
            'status' => "Dataset diproses: {$berhasil} baris tersimpan, {$gagal} gagal, {$hasil['invalidCount']} tidak valid.",
            'detailDataset' => [
                'total' => $hasil['total'],
                'valid' => $hasil['validCount'],
                'invalid' => $hasil['invalidCount'],
                'gagal' => $gagal,
                'errors' => array_slice($hasil['errors'], 0, 10),
            ],
        ]);
    }

    public function template(XlsxWriter $writer): BinaryFileResponse
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'template-emkl-'.Str::random(8).'.xlsx';
        $writer->write($path, [['id_job', ...config('emkl.kolom_wajib')]]);

        return response()->download($path, 'template-dataset-emkl.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
