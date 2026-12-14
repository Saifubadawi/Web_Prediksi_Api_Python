<?php

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class DatasetReader
{
    /**
     * @return array<int, array<int, string>>
     */
    public function read(string $path, string $extension): array
    {
        return match (strtolower($extension)) {
            'csv' => $this->readCsv($path),
            'txt' => $this->readCsv($path),
            'xlsx' => $this->readXlsx($path),
            default => throw new RuntimeException('Format dataset harus CSV atau XLSX.'),
        };
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('File CSV tidak dapat dibaca.');
        }

        $baris = [];

        while (($sel = fgetcsv($handle, 0, ',')) !== false) {
            $sel = array_map(static fn ($nilai): string => trim((string) $nilai), $sel);

            if ($sel === ['']) {
                continue;
            }

            $baris[] = $sel;
        }

        fclose($handle);

        return $baris;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readXlsx(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('File XLSX tidak dapat dibuka.');
        }

        $sharedStrings = $this->sharedStrings($zip);
        $konten = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($konten === false) {
            throw new RuntimeException('Sheet pertama tidak ditemukan di file XLSX.');
        }

        $xml = simplexml_load_string($konten);

        if ($xml === false) {
            throw new RuntimeException('Isi sheet XLSX tidak valid.');
        }

        $baris = [];

        foreach ($xml->sheetData->row as $row) {
            $sel = [];

            foreach ($row->c as $cell) {
                $sel[$this->columnIndex((string) $cell['r'])] = $this->cellValue($cell, $sharedStrings);
            }

            if ($sel === []) {
                continue;
            }

            $panjang = max(array_keys($sel)) + 1;
            $data = [];

            for ($i = 0; $i < $panjang; $i++) {
                $data[] = $sel[$i] ?? '';
            }

            $baris[] = $data;
        }

        return $baris;
    }

    /**
     * @return array<int, string>
     */
    private function sharedStrings(ZipArchive $zip): array
    {
        $konten = $zip->getFromName('xl/sharedStrings.xml');

        if ($konten === false) {
            return [];
        }

        $xml = simplexml_load_string($konten);

        if ($xml === false) {
            return [];
        }

        $hasil = [];

        foreach ($xml->si as $item) {
            $teks = (string) $item->t;

            if ($teks === '') {
                foreach ($item->r as $run) {
                    $teks .= (string) $run->t;
                }
            }

            $hasil[] = $teks;
        }

        return $hasil;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function cellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        if ((string) $cell['t'] === 'inlineStr') {
            return trim((string) $cell->is->t);
        }

        $nilai = (string) $cell->v;

        if ((string) $cell['t'] === 's') {
            return $sharedStrings[(int) $nilai] ?? '';
        }

        return trim($nilai);
    }

    private function columnIndex(string $reference): int
    {
        $huruf = preg_replace('/[^A-Z]/', '', strtoupper($reference)) ?? '';

        if ($huruf === '') {
            return 0;
        }

        $indeks = 0;

        foreach (str_split($huruf) as $karakter) {
            $indeks = $indeks * 26 + (ord($karakter) - 64);
        }

        return $indeks - 1;
    }
}
