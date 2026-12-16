<?php

return [
    'ml_mode' => env('ML_MODE', 'demo'),
    'maksimal_baris' => (int) env('DATASET_MAKSIMAL_BARIS', 1000),
    'ukuran_maksimal_kb' => 51200,
    'evaluation_file' => 'machine-learning/models/evaluation.json',
    'shap_global_file' => 'machine-learning/models/shap_global.json',
    'kolom_wajib' => [
        'tgl_sandar',
        'tgl_pib',
        'jenis_barang',
        'kode_importir',
        'pelayaran',
        'pelabuhan',
        'jumlah_kontainer',
        'jenis_kontainer',
    ],
    'jenis_barang' => [],
    'kode_importir' => [],
    'pelayaran' => [],
    'pelabuhan' => [],
    'jenis_kontainer' => [],
];
