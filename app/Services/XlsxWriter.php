<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class XlsxWriter
{
    /**
     * @param  array<int, array<int, string>>  $baris
     */
    public function write(string $path, array $baris): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Template XLSX tidak dapat dibuat.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRelations());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelations());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheet($baris));
        $zip->close();
    }

    public function writeTemplate(string $path): void
    {
        $headers = ['id_job_asli', 'tgl_sandar', 'tgl_pib', 'jenis_barang', 'kode_importir', 'pelayaran', 'pelabuhan', 'jumlah_kontainer', 'jenis_kontainer'];
        $contoh = ['JOB-001', '2026-01-10', '2026-01-12', 'Elektronik', 'IMP001', 'PEL-A', 'Tanjung Priok', '2', '20FT'];
        $petunjuk = [
            'PETUNJUK:',
            'Isi tgl_sandar & tgl_pib format YYYY-MM-DD (contoh 2026-01-10) atau DD-MM-YYYY/DD/MM/YYYY.',
            'id_job_asli boleh kosong jika belum ada nomor pekerjaan perusahaan.',
            'jumlah_kontainer angka bulat >= 1.',
            'Jangan isi kolom target/prediksi (label, probabilitas, SHAP).',
            '',
            '',
            '',
            '',
        ];

        $this->write($path, [$headers, $contoh, $petunjuk]);
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private function rootRelations(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Dataset" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelations(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<int, array<int, string>>  $baris
     */
    private function sheet(array $baris): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($baris as $nomor => $sel) {
            $xml .= '<row r="'.($nomor + 1).'">';

            foreach ($sel as $kolom => $nilai) {
                $referensi = $this->columnName($kolom).($nomor + 1);
                $xml .= '<c r="'.$referensi.'" t="inlineStr"><is>'
                    .'<t xml:space="preserve">'.htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_XML1, 'UTF-8').'</t>'
                    .'</is></c>';
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private function columnName(int $index): string
    {
        $nama = '';
        $index++;

        while ($index > 0) {
            $index--;
            $nama = chr(65 + ($index % 26)).$nama;
            $index = intdiv($index, 26);
        }

        return $nama;
    }
}
