<?php

namespace App\Services;

use Carbon\Carbon;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class DatasetReader
{
    /**
     * @return array<int, array<int, mixed>>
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

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [];
        }
        $delimiter = $this->detectDelimiter($firstLine);
        rewind($handle);

        $baris = [];

        while (($sel = fgetcsv($handle, 0, $delimiter)) !== false) {
            $sel = array_map(static function ($nilai): string {
                $nilai = trim((string) $nilai);
                $nilai = preg_replace('/^\xEF\xBB\xBF/', '', $nilai) ?? $nilai;

                return trim($nilai);
            }, $sel);

            if ($sel === [] || $sel === ['']) {
                continue;
            }

            $baris[] = $sel;
        }

        fclose($handle);

        return $baris;
    }

    private function detectDelimiter(string $line): string
    {
        $candidates = [',', ';', "\t", '|'];
        $best = ',';
        $bestCount = -1;
        foreach ($candidates as $candidate) {
            $count = substr_count($line, $candidate);
            if ($count > $bestCount) {
                $bestCount = $count;
                $best = $candidate;
            }
        }

        return $best;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readXlsx(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('File XLSX tidak dapat dibuka.');
        }

        $sharedStrings = $this->sharedStrings($zip);
        $styles = $this->dateStyleIndexes($zip);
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
                $sel[$this->columnIndex((string) $cell['r'])] = $this->cellValue($cell, $sharedStrings, $styles);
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
     * @return array<int, bool>
     */
    private function dateStyleIndexes(ZipArchive $zip): array
    {
        $konten = $zip->getFromName('xl/styles.xml');
        if ($konten === false) {
            return [];
        }
        $xml = simplexml_load_string($konten);
        if ($xml === false) {
            return [];
        }

        $numFmtIsDate = [];
        if (isset($xml->numFmts->numFmt)) {
            foreach ($xml->numFmts->numFmt as $numFmt) {
                $id = (int) $numFmt['numFmtId'];
                $code = strtolower((string) $numFmt['formatCode']);
                $numFmtIsDate[$id] = $this->isDateFormatCode($id, $code);
            }
        }

        $result = [];
        if (isset($xml->cellXfs->xf)) {
            foreach ($xml->cellXfs->xf as $index => $xf) {
                $numFmtId = (int) $xf['numFmtId'];
                $isDate = $numFmtIsDate[$numFmtId] ?? $this->isBuiltInDateFormat($numFmtId);
                $result[(int) $index] = $isDate;
            }
        }

        return $result;
    }

    private function isBuiltInDateFormat(int $id): bool
    {
        return ($id >= 14 && $id <= 22) || ($id >= 27 && $id <= 36) || ($id >= 45 && $id <= 47) || ($id >= 50 && $id <= 58);
    }

    private function isDateFormatCode(int $id, string $code): bool
    {
        if ($this->isBuiltInDateFormat($id)) {
            return true;
        }
        if (str_contains($code, ';@')) {
            $code = (string) strstr($code, ';@', true);
        }
        $hasDateToken = (bool) preg_match('/[dmyhs]/i', $code);
        $isPlainNumber = (bool) preg_match('/^[#0,.\s%_-]+$/', $code);

        return $hasDateToken && ! $isPlainNumber;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  array<int, bool>  $dateStyles
     */
    private function cellValue(SimpleXMLElement $cell, array $sharedStrings, array $dateStyles = []): mixed
    {
        if ((string) $cell['t'] === 'inlineStr') {
            return trim((string) $cell->is->t);
        }

        $nilai = (string) $cell->v;
        $type = (string) $cell['t'];

        if ($type === 's') {
            return $sharedStrings[(int) $nilai] ?? '';
        }

        if ($type === 'b') {
            return $nilai === '1' ? '1' : '0';
        }

        $styleIndex = isset($cell['s']) ? (int) $cell['s'] : null;
        $isDate = $styleIndex !== null && ($dateStyles[$styleIndex] ?? false);
        if ($isDate && $nilai !== '' && is_numeric($nilai)) {
            $parsed = $this->excelSerialToDateString((float) $nilai);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        if ($type === 'n' && $nilai !== '' && is_numeric($nilai)) {
            $float = (float) $nilai;
            if (floor($float) === $float && abs($float) < 1e15) {
                return (string) (int) $float;
            }

            return rtrim(rtrim(sprintf('%.10F', $float), '0'), '.');
        }

        return trim($nilai);
    }

    private function excelSerialToDateString(float $nilai): ?string
    {
        if ($nilai < 1 || $nilai > 100000) {
            return null;
        }
        $hari = (int) floor($nilai);
        try {
            $base = Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC');
            $tanggal = $base->copy()->addDays($hari);
            if ((int) $tanggal->year < 1990 || (int) $tanggal->year > 2100) {
                return null;
            }

            return $tanggal->toDateString();
        } catch (\Throwable) {
            return null;
        }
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
