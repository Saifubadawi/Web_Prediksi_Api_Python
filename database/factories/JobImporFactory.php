<?php

namespace Database\Factories;

use App\Models\JobImpor;
use App\SumberData;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobImpor>
 */
class JobImporFactory extends Factory
{
    public function definition(): array
    {
        $tanggalSandar = fake()->dateTimeBetween('-60 days', '-10 days');
        $jedaHari = fake()->numberBetween(1, 7);
        $tanggalPib = (clone $tanggalSandar)->modify('+'.$jedaHari.' days');

        return [
            'id_job' => 'DEMO-'.fake()->unique()->numerify('####'),
            'tgl_sandar' => $tanggalSandar->format('Y-m-d'),
            'tgl_pib' => $tanggalPib->format('Y-m-d'),
            'jenis_barang' => 'Jenis barang contoh '.fake()->numberBetween(1, 5),
            'kode_importir' => 'IMP-CONTOH-'.fake()->numberBetween(1, 5),
            'pelayaran' => 'Pelayaran contoh '.fake()->numberBetween(1, 3),
            'pelabuhan' => 'Pelabuhan contoh '.fake()->numberBetween(1, 3),
            'jumlah_kontainer' => fake()->numberBetween(1, 12),
            'jenis_kontainer' => 'Kontainer contoh '.fake()->randomElement(['20ft', '40ft']),
            'jeda_sandar_pib' => $jedaHari,
            'hari_pib' => (int) $tanggalPib->format('d'),
            'bulan_pib' => (int) $tanggalPib->format('m'),
            'sumber_data' => SumberData::Demo,
        ];
    }
}
