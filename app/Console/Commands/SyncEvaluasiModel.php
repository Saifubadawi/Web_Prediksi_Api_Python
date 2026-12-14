<?php

namespace App\Console\Commands;

use App\Models\ModelEvaluation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('emkl:sync-evaluasi {--file=}')]
#[Description('Mengisi tabel model_evaluations dari artefak evaluation.json')]
class SyncEvaluasiModel extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $path = $this->option('file') ?: base_path((string) config('emkl.evaluation_file'));

        if (! is_string($path) || ! is_file($path)) {
            $this->error("Artefak evaluasi tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $konten = file_get_contents($path);

        if ($konten === false) {
            $this->error("Artefak evaluasi tidak dapat dibaca: {$path}");

            return self::FAILURE;
        }

        $data = json_decode($konten, true);

        if (! is_array($data)) {
            $this->error('Isi evaluation.json bukan JSON yang valid.');

            return self::FAILURE;
        }

        $entri = $data['results'] ?? $data;

        if (! is_array($entri)) {
            $this->error('Format evaluation.json harus berupa daftar hasil.');

            return self::FAILURE;
        }

        $jumlah = 0;

        foreach ($entri as $item) {
            if (! is_array($item) || ! in_array($item['algorithm'] ?? null, ['random_forest', 'xgboost'], true)) {
                $this->warn('Entri dilewati: algoritma tidak dikenali.');

                continue;
            }

            $metrik = ['accuracy', 'precision', 'recall', 'f1_score', 'roc_auc'];
            $valid = true;

            foreach ($metrik as $kunci) {
                if (! isset($item[$kunci]) || ! is_numeric($item[$kunci])) {
                    $valid = false;
                    break;
                }
            }

            if (! $valid) {
                $this->warn('Entri dilewati: metrik tidak lengkap.');

                continue;
            }

            $versi = (string) ($item['model_version'] ?? 'v1');

            ModelEvaluation::updateOrCreate(
                ['algorithm' => $item['algorithm'], 'model_version' => $versi],
                [
                    'accuracy' => (float) $item['accuracy'],
                    'precision' => (float) $item['precision'],
                    'recall' => (float) $item['recall'],
                    'f1_score' => (float) $item['f1_score'],
                    'roc_auc' => (float) $item['roc_auc'],
                    'training_size' => (int) ($item['training_size'] ?? 0),
                    'testing_size' => (int) ($item['testing_size'] ?? 0),
                ]
            );

            $jumlah++;
        }

        $this->info("Sinkronisasi selesai: {$jumlah} entri evaluasi disimpan.");

        return self::SUCCESS;
    }
}
