<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluationSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_sinkronisasi_evaluasi_dari_artefak_json(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'evaluasi-'.uniqid().'.json';
        file_put_contents($path, json_encode([
            [
                'algorithm' => 'random_forest',
                'accuracy' => 0.9,
                'precision' => 0.8,
                'recall' => 0.7,
                'f1_score' => 0.75,
                'roc_auc' => 0.85,
                'training_size' => 800,
                'testing_size' => 200,
                'model_version' => 'v1',
            ],
        ]));

        $this->artisan('emkl:sync-evaluasi', ['--file' => $path])->assertSuccessful();

        $this->assertDatabaseCount('model_evaluations', 1);
        $this->assertDatabaseHas('model_evaluations', [
            'algorithm' => 'random_forest',
            'model_version' => 'v1',
            'roc_auc' => 0.85,
        ]);

        $this->get(route('evaluasi-model.index'))
            ->assertOk()
            ->assertSee('0.9000')
            ->assertSee('0.8500');

        unlink($path);
    }

    public function test_sinkronisasi_gagal_bila_artefak_tidak_ada(): void
    {
        $this->artisan('emkl:sync-evaluasi', [
            '--file' => sys_get_temp_dir().DIRECTORY_SEPARATOR.'tidak-ada-'.uniqid().'.json',
        ])->assertFailed();

        $this->assertDatabaseCount('model_evaluations', 0);
    }
}
