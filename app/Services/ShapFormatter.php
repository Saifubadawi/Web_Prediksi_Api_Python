<?php

namespace App\Services;

use App\Models\ShapResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ShapFormatter
{
    private const LABEL_FITUR = [
        'jeda_sandar_pib' => 'Jeda Sandar ke PIB',
        'hari_pib' => 'Hari PIB',
        'bulan_pib' => 'Bulan PIB',
        'jenis_barang' => 'Jenis Barang',
        'kode_importir' => 'Kode Importir',
        'pelayaran' => 'Pelayaran',
        'pelabuhan' => 'Pelabuhan',
        'jumlah_kontainer' => 'Jumlah Kontainer',
        'jenis_kontainer' => 'Jenis Kontainer',
    ];

    /**
     * @param  Collection<int, ShapResult>  $shapResults
     * @return array{
     *     fiturUtama: array<int, array{key: string, label: string, shap_value: float}>,
     *     detailTeratas: array<int, array{feature_name: string, label: string, shap_value: float}>
     * }
     */
    public function ringkasLokal(Collection $shapResults): array
    {
        if ($shapResults->isEmpty()) {
            return ['fiturUtama' => [], 'detailTeratas' => []];
        }

        $teragregasi = [];
        $semuaDetail = [];

        foreach ($shapResults as $item) {
            $nama = (string) $item->feature_name;
            $nilai = (float) $item->shap_value;
            $kunci = $this->ekstrakKunciFitur($nama);

            if (! isset($teragregasi[$kunci])) {
                $teragregasi[$kunci] = [
                    'key' => $kunci,
                    'label' => self::LABEL_FITUR[$kunci] ?? $this->judulDariKunci($kunci),
                    'shap_value' => 0.0,
                ];
            }

            $teragregasi[$kunci]['shap_value'] += $nilai;

            $semuaDetail[] = [
                'feature_name' => $nama,
                'label' => $this->formatLabelLengkap($nama),
                'shap_value' => $nilai,
            ];
        }

        $fiturUtama = array_values($teragregasi);
        usort($fiturUtama, static fn (array $a, array $b): int => abs($b['shap_value']) <=> abs($a['shap_value']));

        $nonNol = array_values(array_filter(
            $semuaDetail,
            static fn (array $item): bool => abs($item['shap_value']) > 1e-9
        ));
        $kandidatDetail = $nonNol !== [] ? $nonNol : $semuaDetail;
        usort($kandidatDetail, static fn (array $a, array $b): int => abs($b['shap_value']) <=> abs($a['shap_value']));

        return [
            'fiturUtama' => $fiturUtama,
            'detailTeratas' => array_slice($kandidatDetail, 0, 10),
        ];
    }

    /**
     * @return array<string, array<int, array{feature_name: string, label: string, short_label: string, mean_abs_shap: float}>>
     */
    public function muatGlobal(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }

        $konten = file_get_contents($path);
        if ($konten === false) {
            return [];
        }

        $data = json_decode($konten, true);
        if (! is_array($data) || ! is_array($data['algorithms'] ?? null)) {
            return [];
        }

        $hasil = [];

        foreach ($data['algorithms'] as $algoritma => $daftar) {
            if (! is_string($algoritma) || ! is_array($daftar)) {
                continue;
            }

            $baris = [];
            foreach ($daftar as $entri) {
                if (! is_array($entri) || ! isset($entri['feature_name'], $entri['mean_abs_shap']) || ! is_numeric($entri['mean_abs_shap'])) {
                    continue;
                }

                $nama = (string) $entri['feature_name'];
                $label = $this->formatLabelLengkap($nama);

                $baris[] = [
                    'feature_name' => $nama,
                    'label' => $label,
                    'short_label' => Str::limit($label, 38),
                    'mean_abs_shap' => (float) $entri['mean_abs_shap'],
                ];
            }

            if ($baris !== []) {
                usort($baris, static fn (array $a, array $b): int => $b['mean_abs_shap'] <=> $a['mean_abs_shap']);
                $hasil[$algoritma] = $baris;
            }
        }

        return $hasil;
    }

    public function formatLabelLengkap(string $featureName): string
    {
        if (str_starts_with($featureName, 'numerik__')) {
            $kunci = substr($featureName, strlen('numerik__'));

            return self::LABEL_FITUR[$kunci] ?? $this->judulDariKunci($kunci);
        }

        if (str_starts_with($featureName, 'kategori__')) {
            $sisa = substr($featureName, strlen('kategori__'));
            foreach (array_keys(self::LABEL_FITUR) as $kunci) {
                if (str_starts_with($sisa, $kunci.'_')) {
                    $nilai = substr($sisa, strlen($kunci) + 1);

                    return self::LABEL_FITUR[$kunci].': '.$nilai;
                }
            }

            return $this->judulDariKunci($sisa);
        }

        return self::LABEL_FITUR[$featureName] ?? $this->judulDariKunci($featureName);
    }

    private function ekstrakKunciFitur(string $featureName): string
    {
        $tanpaPrefix = $featureName;
        if (str_starts_with($tanpaPrefix, 'numerik__')) {
            $tanpaPrefix = substr($tanpaPrefix, strlen('numerik__'));
        } elseif (str_starts_with($tanpaPrefix, 'kategori__')) {
            $tanpaPrefix = substr($tanpaPrefix, strlen('kategori__'));
        }

        foreach (array_keys(self::LABEL_FITUR) as $kunci) {
            if ($tanpaPrefix === $kunci || str_starts_with($tanpaPrefix, $kunci.'_')) {
                return $kunci;
            }
        }

        return $tanpaPrefix;
    }

    private function judulDariKunci(string $kunci): string
    {
        return ucwords(str_replace('_', ' ', $kunci));
    }
}
