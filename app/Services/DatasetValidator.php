<?php

namespace App\Services;

use Carbon\Carbon;
use DateTime;
use Illuminate\Support\Str;

class DatasetValidator
{
    private const LABEL = [
        'tgl_sandar' => 'Tgl Sandar',
        'tgl_pib' => 'Tgl PIB',
        'jenis_barang' => 'Jenis Barang',
        'kode_importir' => 'Kode Importir',
        'pelayaran' => 'Pelayaran',
        'pelabuhan' => 'Pelabuhan',
        'jumlah_kontainer' => 'Jumlah Kontainer',
        'jenis_kontainer' => 'Jenis Kontainer',
    ];

    private const ALIAS = [
        'id_job' => 'id_job',
        'idjob' => 'id_job',
        'id' => 'id_job',
        'tanggal_sandar' => 'tgl_sandar',
        'tglsandar' => 'tgl_sandar',
        'tanggal_sandar_kapal' => 'tgl_sandar',
        'tanggal_pib' => 'tgl_pib',
        'tglpib' => 'tgl_pib',
        'jenisbarang' => 'jenis_barang',
        'barang' => 'jenis_barang',
        'kodeimportir' => 'kode_importir',
        'importir' => 'kode_importir',
        'perusahaan_pelayaran' => 'pelayaran',
        'shipping_line' => 'pelayaran',
        'pelabuhan_muat' => 'pelabuhan',
        'jumlahkontainer' => 'jumlah_kontainer',
        'jumlah_kontainer_teus' => 'jumlah_kontainer',
        'tipe_kontainer' => 'jenis_kontainer',
        'jeniskontainer' => 'jenis_kontainer',
    ];

    /**
     * @param  array<int, array<int, string>>  $baris
     * @return array{total: int, valid: array<int, array<string, mixed>>, errors: array<int, array{baris: int, pesan: string}>, validCount: int, invalidCount: int}
     */
    public function validate(array $baris): array
    {
        if ($baris === []) {
            return $this->hasil(0, [], [['baris' => 1, 'pesan' => 'File dataset kosong.']]);
        }

        $header = array_shift($baris);
        $peta = [];

        foreach ($header as $indeks => $nama) {
            $kunci = $this->normalisasi((string) $nama);
            $kolom = self::ALIAS[$kunci] ?? (in_array($kunci, config('emkl.kolom_wajib'), true) ? $kunci : null);

            if ($kolom !== null && ! isset($peta[$kolom])) {
                $peta[$kolom] = $indeks;
            }
        }

        $kurang = array_diff(config('emkl.kolom_wajib'), array_keys($peta));

        if ($kurang !== []) {
            $label = array_map(fn (string $kolom): string => self::LABEL[$kolom], $kurang);

            return $this->hasil(count($baris), [], [[
                'baris' => 1,
                'pesan' => 'Kolom wajib tidak ditemukan: '.implode(', ', $label).'.',
            ]]);
        }

        $batas = (int) config('emkl.maksimal_baris', 1000);

        if (count($baris) > $batas) {
            return $this->hasil(count($baris), [], [[
                'baris' => 1,
                'pesan' => "Dataset melebihi batas {$batas} baris.",
            ]]);
        }

        $valid = [];
        $errors = [];

        foreach ($baris as $offset => $sel) {
            $nomorBaris = $offset + 2;

            if ($this->barisKosong($sel)) {
                continue;
            }

            $data = [];
            $masalah = [];

            foreach (config('emkl.kolom_wajib') as $kolom) {
                $nilai = trim((string) ($sel[$peta[$kolom]] ?? ''));

                if ($nilai === '') {
                    $masalah[] = self::LABEL[$kolom].' kosong';

                    continue;
                }

                $data[$kolom] = $nilai;
            }

            if (isset($peta['id_job'])) {
                $idJob = trim((string) ($sel[$peta['id_job']] ?? ''));
                $data['id_job'] = $idJob !== ''
                    ? $idJob
                    : 'IMP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            } else {
                $data['id_job'] = 'IMP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            }

            if ($masalah !== []) {
                $errors[] = ['baris' => $nomorBaris, 'pesan' => implode('; ', $masalah)];

                continue;
            }

            $tanggalSandar = $this->tanggal($data['tgl_sandar']);
            $tanggalPib = $this->tanggal($data['tgl_pib']);

            if ($tanggalSandar === null) {
                $masalah[] = 'Tgl Sandar tidak valid (gunakan YYYY-MM-DD)';
            }

            if ($tanggalPib === null) {
                $masalah[] = 'Tgl PIB tidak valid (gunakan YYYY-MM-DD)';
            }

            if ($tanggalSandar !== null && $tanggalPib !== null && $tanggalPib->lessThan($tanggalSandar)) {
                $masalah[] = 'Tgl PIB tidak boleh sebelum Tgl Sandar';
            }

            if (! ctype_digit($data['jumlah_kontainer']) || (int) $data['jumlah_kontainer'] < 1) {
                $masalah[] = 'Jumlah Kontainer harus bilangan bulat minimal 1';
            }

            if ($masalah !== []) {
                $errors[] = ['baris' => $nomorBaris, 'pesan' => implode('; ', $masalah)];

                continue;
            }

            $data['jumlah_kontainer'] = (int) $data['jumlah_kontainer'];
            $data['jeda_sandar_pib'] = $tanggalSandar->diffInDays($tanggalPib, false);
            $data['hari_pib'] = (int) $tanggalPib->day;
            $data['bulan_pib'] = (int) $tanggalPib->month;
            $valid[] = $data;
        }

        return $this->hasil(count($baris), $valid, $errors);
    }

    /**
     * @param  array<int, array<string, mixed>>  $valid
     * @param  array<int, array{baris: int, pesan: string}>  $errors
     * @return array{total: int, valid: array<int, array<string, mixed>>, errors: array<int, array{baris: int, pesan: string}>, validCount: int, invalidCount: int}
     */
    private function hasil(int $total, array $valid, array $errors): array
    {
        return [
            'total' => $total,
            'valid' => $valid,
            'errors' => $errors,
            'validCount' => count($valid),
            'invalidCount' => count($errors),
        ];
    }

    /**
     * @param  array<int, string>  $sel
     */
    private function barisKosong(array $sel): bool
    {
        foreach ($sel as $nilai) {
            if (trim($nilai) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalisasi(string $nama): string
    {
        $nama = preg_replace('/[^a-zA-Z0-9]+/', '_', strtolower($nama)) ?? '';

        return trim($nama, '_');
    }

    private function tanggal(string $nilai): ?Carbon
    {
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y'] as $format) {
            $objek = DateTime::createFromFormat('!'.$format, $nilai);
            $kesalahan = DateTime::getLastErrors();

            if ($objek !== false && ($kesalahan === false || ($kesalahan['warning_count'] === 0 && $kesalahan['error_count'] === 0))) {
                return Carbon::instance($objek)->startOfDay();
            }
        }

        return null;
    }
}
