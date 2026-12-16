<?php

namespace App\Services;

use Carbon\Carbon;
use DateTimeInterface;

class DatasetValidator
{
    /** @var array<string, string> */
    private const LABEL = [
        'id_job_asli' => 'ID Job Asli',
        'tgl_sandar' => 'Tgl Sandar',
        'tgl_pib' => 'Tgl PIB',
        'jenis_barang' => 'Jenis Barang',
        'kode_importir' => 'Kode Importir',
        'pelayaran' => 'Pelayaran',
        'pelabuhan' => 'Pelabuhan',
        'jumlah_kontainer' => 'Jumlah Kontainer',
        'jenis_kontainer' => 'Jenis Kontainer',
    ];

    /** @var array<string, string> */
    private const ALIAS = [
        'id_job' => 'id_job_asli',
        'id_job_asli' => 'id_job_asli',
        'idjob' => 'id_job_asli',
        'nomor_job' => 'id_job_asli',
        'no_job' => 'id_job_asli',
        'job_no' => 'id_job_asli',
        'job_number' => 'id_job_asli',
        'nomor_pekerjaan' => 'id_job_asli',
        'no_pekerjaan' => 'id_job_asli',

        'tgl_sandar' => 'tgl_sandar',
        'tanggal_sandar' => 'tgl_sandar',
        'tanggal_sandar_kapal' => 'tgl_sandar',
        'tgl_sandar_kapal' => 'tgl_sandar',
        'tglsandar' => 'tgl_sandar',

        'tgl_pib' => 'tgl_pib',
        'tanggal_pib' => 'tgl_pib',
        'tanggal_pengajuan_pib' => 'tgl_pib',
        'tgl_pengajuan_pib' => 'tgl_pib',
        'tglpib' => 'tgl_pib',

        'jenis_barang' => 'jenis_barang',
        'jenisbarang' => 'jenis_barang',
        'nama_barang' => 'jenis_barang',
        'barang' => 'jenis_barang',
        'komoditas' => 'jenis_barang',

        'kode_importir' => 'kode_importir',
        'kodeimportir' => 'kode_importir',
        'importir' => 'kode_importir',
        'nama_importir' => 'kode_importir',
        'customer' => 'kode_importir',

        'pelayaran' => 'pelayaran',
        'perusahaan_pelayaran' => 'pelayaran',
        'shipping_line' => 'pelayaran',
        'shippingline' => 'pelayaran',
        'carrier' => 'pelayaran',

        'pelabuhan' => 'pelabuhan',
        'pelabuhan_muat' => 'pelabuhan',
        'pelabuhan_bongkar' => 'pelabuhan',
        'port' => 'pelabuhan',
        'nama_pelabuhan' => 'pelabuhan',

        'jumlah_kontainer' => 'jumlah_kontainer',
        'jumlahkontainer' => 'jumlah_kontainer',
        'jml_kontainer' => 'jumlah_kontainer',
        'jumlah_container' => 'jumlah_kontainer',
        'qty_kontainer' => 'jumlah_kontainer',
        'jumlah_kontainer_teus' => 'jumlah_kontainer',

        'jenis_kontainer' => 'jenis_kontainer',
        'jeniskontainer' => 'jenis_kontainer',
        'tipe_kontainer' => 'jenis_kontainer',
        'type_kontainer' => 'jenis_kontainer',
        'ukuran_kontainer' => 'jenis_kontainer',
    ];

    /**
     * @param  array<int, array<int, mixed>>  $baris
     * @param  array<string, string>  $mapping  map kolom_sistem => nama_header_atau_index
     * @return array{total: int, valid: array<int, array<string, mixed>>, errors: array<int, array{baris: int, pesan: string}>, validCount: int, invalidCount: int, mapping: array<string, int|null>, headers: array<int, string>}
     */
    public function validate(array $baris, array $mapping = [], array $existingJobAsli = []): array
    {
        if ($baris === []) {
            return $this->hasil(0, [], [['baris' => 1, 'pesan' => 'File dataset kosong.']], [], []);
        }

        $header = array_map(static fn ($v): string => trim((string) $v), array_shift($baris));
        $peta = $this->resolveMapping($header, $mapping);

        $kurang = array_values(array_diff(config('emkl.kolom_wajib'), array_keys(array_filter($peta, static fn ($v) => $v !== null))));
        if ($kurang !== []) {
            $label = array_map(fn (string $kolom): string => self::LABEL[$kolom] ?? $kolom, $kurang);

            return $this->hasil(count($baris), [], [[
                'baris' => 1,
                'pesan' => 'Kolom wajib tidak ditemukan: '.implode(', ', $label).'. Gunakan pemetaan kolom atau template resmi.',
            ]], $peta, $header);
        }

        $batas = (int) config('emkl.maksimal_baris', 1000);
        if (count($baris) > $batas) {
            return $this->hasil(count($baris), [], [[
                'baris' => 1,
                'pesan' => "Dataset melebihi batas {$batas} baris.",
            ]], $peta, $header);
        }

        $valid = [];
        $errors = [];
        $seenJobAsli = [];
        $existingLookup = [];
        foreach ($existingJobAsli as $v) {
            $k = $this->normalisasiIdJob((string) $v);
            if ($k !== '') {
                $existingLookup[$k] = true;
            }
        }

        foreach ($baris as $offset => $sel) {
            $nomorBaris = $offset + 2;
            if ($this->barisKosong($sel)) {
                continue;
            }

            $data = [];
            $masalah = [];

            foreach (config('emkl.kolom_wajib') as $kolom) {
                $indeks = $peta[$kolom] ?? null;
                $nilai = $indeks !== null ? $this->nilaiSel($sel[$indeks] ?? '') : '';
                if ($nilai === '') {
                    $masalah[] = (self::LABEL[$kolom] ?? $kolom).' kosong';

                    continue;
                }
                $data[$kolom] = $nilai;
            }

            $idJobAsli = null;
            $indeksId = $peta['id_job_asli'] ?? null;
            if ($indeksId !== null) {
                $rawId = $this->nilaiSel($sel[$indeksId] ?? '');
                if ($rawId !== '') {
                    $idJobAsli = $this->normalisasiTeks($rawId);
                }
            }

            if ($masalah !== []) {
                $errors[] = ['baris' => $nomorBaris, 'pesan' => implode('; ', $masalah)];

                continue;
            }

            $tanggalSandar = $this->tanggal($data['tgl_sandar']);
            $tanggalPib = $this->tanggal($data['tgl_pib']);

            if ($tanggalSandar === null) {
                $masalah[] = 'Tgl Sandar tidak valid (gunakan YYYY-MM-DD, DD-MM-YYYY, atau DD/MM/YYYY; tanggal Excel didukung)';
            }
            if ($tanggalPib === null) {
                $masalah[] = 'Tgl PIB tidak valid (gunakan YYYY-MM-DD, DD-MM-YYYY, atau DD/MM/YYYY; tanggal Excel didukung)';
            }
            if ($tanggalSandar !== null && $tanggalPib !== null && $tanggalPib->lessThan($tanggalSandar)) {
                $masalah[] = 'Tgl PIB tidak boleh sebelum Tgl Sandar';
            }

            $jumlah = $this->jumlahKontainer($data['jumlah_kontainer']);
            if ($jumlah === null) {
                $masalah[] = 'Jumlah Kontainer harus bilangan bulat positif (minimal 1)';
            }

            $jenisBarang = $this->normalisasiKategori($data['jenis_barang']);
            $kodeImportir = $this->normalisasiKode($data['kode_importir']);
            $pelayaran = $this->normalisasiKategori($data['pelayaran']);
            $pelabuhan = $this->normalisasiKategori($data['pelabuhan']);
            $jenisKontainer = $this->normalisasiKode($data['jenis_kontainer']);

            if ($idJobAsli !== null) {
                $k = $this->normalisasiIdJob($idJobAsli);
                if (isset($seenJobAsli[$k])) {
                    $masalah[] = 'ID Job Asli duplikat di dalam file (baris pertama: '.$seenJobAsli[$k].')';
                } elseif (isset($existingLookup[$k])) {
                    $masalah[] = 'ID Job Asli sudah ada di database (duplikasi)';
                } else {
                    $seenJobAsli[$k] = $nomorBaris;
                }
            }

            if ($masalah !== []) {
                $errors[] = ['baris' => $nomorBaris, 'pesan' => implode('; ', $masalah)];

                continue;
            }

            $valid[] = [
                'id_job_asli' => $idJobAsli,
                'tgl_sandar' => $tanggalSandar->toDateString(),
                'tgl_pib' => $tanggalPib->toDateString(),
                'jenis_barang' => $jenisBarang,
                'kode_importir' => $kodeImportir,
                'pelayaran' => $pelayaran,
                'pelabuhan' => $pelabuhan,
                'jumlah_kontainer' => $jumlah,
                'jenis_kontainer' => $jenisKontainer,
                'jeda_sandar_pib' => $tanggalSandar->diffInDays($tanggalPib, false),
                'hari_pib' => (int) $tanggalPib->day,
                'bulan_pib' => (int) $tanggalPib->month,
            ];
        }

        return $this->hasil(count($baris), $valid, $errors, $peta, $header);
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<string, string>  $mapping
     * @return array<string, int|null>
     */
    public function resolveMapping(array $header, array $mapping = []): array
    {
        $peta = [
            'id_job_asli' => null,
            'tgl_sandar' => null,
            'tgl_pib' => null,
            'jenis_barang' => null,
            'kode_importir' => null,
            'pelayaran' => null,
            'pelabuhan' => null,
            'jumlah_kontainer' => null,
            'jenis_kontainer' => null,
        ];

        $normalizedHeaders = [];
        foreach ($header as $indeks => $nama) {
            $normalizedHeaders[$this->normalisasi((string) $nama)] = $indeks;
        }

        foreach ($mapping as $kolomSistem => $namaHeader) {
            $kolomSistem = $this->normalisasi((string) $kolomSistem);
            $kolomSistem = self::ALIAS[$kolomSistem] ?? $kolomSistem;
            if (! array_key_exists($kolomSistem, $peta)) {
                continue;
            }
            $key = $this->normalisasi((string) $namaHeader);
            if ($key !== '' && isset($normalizedHeaders[$key])) {
                $peta[$kolomSistem] = $normalizedHeaders[$key];
            }
        }

        foreach ($header as $indeks => $nama) {
            $kunci = $this->normalisasi((string) $nama);
            $kolom = self::ALIAS[$kunci] ?? (in_array($kunci, config('emkl.kolom_wajib'), true) ? $kunci : null);
            if ($kolom !== null && array_key_exists($kolom, $peta) && $peta[$kolom] === null) {
                $peta[$kolom] = $indeks;
            }
        }

        return $peta;
    }

    /**
     * @param  array<int, array<string, mixed>>  $valid
     * @param  array<int, array{baris: int, pesan: string}>  $errors
     * @param  array<string, int|null>  $mapping
     * @param  array<int, string>  $headers
     * @return array{total: int, valid: array<int, array<string, mixed>>, errors: array<int, array{baris: int, pesan: string}>, validCount: int, invalidCount: int, mapping: array<string, int|null>, headers: array<int, string>}
     */
    private function hasil(int $total, array $valid, array $errors, array $mapping = [], array $headers = []): array
    {
        return [
            'total' => $total,
            'valid' => $valid,
            'errors' => $errors,
            'validCount' => count($valid),
            'invalidCount' => count($errors),
            'mapping' => $mapping,
            'headers' => $headers,
        ];
    }

    /**
     * @param  array<int, mixed>  $sel
     */
    private function barisKosong(array $sel): bool
    {
        foreach ($sel as $nilai) {
            if ($this->nilaiSel($nilai) !== '') {
                return false;
            }
        }

        return true;
    }

    private function nilaiSel(mixed $nilai): string
    {
        if ($nilai === null) {
            return '';
        }
        if ($nilai instanceof DateTimeInterface) {
            return Carbon::instance(\DateTime::createFromInterface($nilai))->format('Y-m-d');
        }
        if (is_int($nilai) || is_float($nilai)) {
            if (is_float($nilai) && floor($nilai) === $nilai) {
                return (string) (int) $nilai;
            }

            return rtrim(rtrim(sprintf('%.10F', $nilai), '0'), '.');
        }

        $string = trim((string) $nilai);
        $string = preg_replace('/^\xEF\xBB\xBF/', '', $string) ?? $string;

        return trim($string);
    }

    private function normalisasi(string $nama): string
    {
        $nama = preg_replace('/^\xEF\xBB\xBF/', '', $nama) ?? $nama;
        $nama = preg_replace('/[^a-zA-Z0-9]+/', '_', strtolower(trim($nama))) ?? '';

        return trim($nama, '_');
    }

    private function normalisasiTeks(string $nilai): string
    {
        $nilai = preg_replace('/\s+/', ' ', trim($nilai)) ?? trim($nilai);

        return trim($nilai);
    }

    private function normalisasiKategori(string $nilai): string
    {
        return $this->normalisasiTeks($nilai);
    }

    private function normalisasiKode(string $nilai): string
    {
        $nilai = $this->normalisasiTeks($nilai);

        return strtoupper($nilai);
    }

    private function normalisasiIdJob(string $nilai): string
    {
        return strtoupper($this->normalisasiTeks($nilai));
    }

    private function jumlahKontainer(string $nilai): ?int
    {
        $nilai = str_replace([',', ' '], ['', ''], trim($nilai));
        if ($nilai === '' || ! preg_match('/^\d+$/', $nilai)) {
            return null;
        }
        $jumlah = (int) $nilai;

        return $jumlah >= 1 ? $jumlah : null;
    }

    private function tanggal(string $nilai): ?Carbon
    {
        $nilai = trim($nilai);
        if ($nilai === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}T/', $nilai)) {
            try {
                return Carbon::parse($nilai)->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'd.m.Y'] as $format) {
            $objek = \DateTime::createFromFormat('!'.$format, $nilai);
            $kesalahan = \DateTime::getLastErrors();
            if ($objek !== false && ($kesalahan === false || ($kesalahan['warning_count'] === 0 && $kesalahan['error_count'] === 0))) {
                $carbon = Carbon::instance($objek)->startOfDay();
                if ($carbon->format($format) === $nilai || $this->samaTanggal($carbon, $nilai, $format)) {
                    return $carbon;
                }
            }
        }

        if (is_numeric($nilai)) {
            return $this->tanggalDariExcelSerial((float) $nilai);
        }

        return null;
    }

    private function samaTanggal(Carbon $carbon, string $nilai, string $format): bool
    {
        $normalizedInput = str_replace(['.', '/'], '-', $nilai);
        $normalizedParsed = str_replace(['.', '/'], '-', $carbon->format($format));

        return $normalizedInput === $normalizedParsed;
    }

    private function tanggalDariExcelSerial(float $nilai): ?Carbon
    {
        if ($nilai < 1 || $nilai > 100000) {
            return null;
        }
        $hari = (int) floor($nilai);
        if (abs($nilai - $hari) > 0.00001) {
            // waktu diabaikan tapi tanggal tetap boleh
        }
        try {
            $base = Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC');
            $tanggal = $base->copy()->addDays($hari);
            if ((int) $tanggal->year < 1990 || (int) $tanggal->year > 2100) {
                return null;
            }

            return $tanggal->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
