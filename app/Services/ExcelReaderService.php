<?php

namespace App\Services;

use ZipArchive;

class ExcelReaderService
{
    /**
     * Lit un fichier Excel (.xlsx) ou CSV (.csv) et retourne un tableau de lignes
     * Chaque ligne est un tableau indexé numériquement : [0 => 'val', 1 => 'val', ...]
     *
     * @param string $filePath
     * @param string $extension
     * @return array<int, array<int, string>>
     */
    public function parseFile(string $filePath, string $extension): array
    {
        $ext = strtolower($extension);

        if ($ext === 'csv' || $ext === 'txt') {
            return $this->parseCsv($filePath);
        }

        if ($ext === 'xlsx' || $ext === 'xls') {
            return $this->parseXlsx($filePath);
        }

        // Par défaut tenter CSV
        return $this->parseCsv($filePath);
    }

    /**
     * Parse un fichier CSV avec auto-détection du séparateur (point-virgule, virgule ou tabulation)
     */
    public function parseCsv(string $filePath): array
    {
        if (!file_exists($filePath)) {
            return [];
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return [];
        }

        // Lire le début pour détecter le BOM et le séparateur
        $sample = fread($handle, 2048);
        rewind($handle);

        // Retirer BOM UTF-8 si présent
        if (str_starts_with($sample, "\xEF\xBB\xBF")) {
            fseek($handle, 3);
        }

        $countSemi = substr_count($sample, ';');
        $countComma = substr_count($sample, ',');
        $countTab = substr_count($sample, "\t");

        $delimiter = ';';
        if ($countComma > $countSemi && $countComma > $countTab) {
            $delimiter = ',';
        } elseif ($countTab > $countSemi && $countTab > $countComma) {
            $delimiter = "\t";
        }

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            // Ignorer lignes 100% vides
            $hasContent = false;
            $cleanRow = [];
            foreach ($row as $cell) {
                $val = trim((string) $cell);
                if (!mb_check_encoding($val, 'UTF-8')) {
                    $val = mb_convert_encoding($val, 'UTF-8', 'Windows-1252');
                }
                if ($val !== '') {
                    $hasContent = true;
                }
                $cleanRow[] = $val;
            }
            if ($hasContent) {
                $rows[] = $cleanRow;
            }
        }

        fclose($handle);
        return $rows;
    }

    /**
     * Parse un fichier XLSX standard en lisant le ZIP et les XML
     */
    public function parseXlsx(string $filePath): array
    {
        if (!class_exists('ZipArchive')) {
            // Fallback CSV
            return $this->parseCsv($filePath);
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        // 1. Lire sharedStrings.xml si disponible
        $sharedStrings = [];
        $sharedXmlContent = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXmlContent !== false) {
            $xml = @simplexml_load_string($sharedXmlContent);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $fullText = '';
                        foreach ($si->r as $r) {
                            $fullText .= (string) ($r->t ?? '');
                        }
                        $sharedStrings[] = $fullText;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // 2. Trouver la première feuille de calcul
        $sheetXmlContent = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXmlContent === false) {
            // Chercher par motif
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if (preg_match('#xl/worksheets/sheet\d+\.xml#i', $entryName)) {
                    $sheetXmlContent = $zip->getFromIndex($i);
                    break;
                }
            }
        }

        if ($sheetXmlContent === false) {
            $zip->close();
            return [];
        }

        $xml = @simplexml_load_string($sheetXmlContent);
        if (!$xml || !isset($xml->sheetData)) {
            $zip->close();
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $rowNode) {
            $rowCells = [];
            foreach ($rowNode->c as $cell) {
                $cellRef = (string) $cell['r']; // ex: 'A1', 'C2'
                $colIndex = $this->columnRefToIndex($cellRef);

                $type = (string) ($cell['t'] ?? '');
                $val = '';

                if ($type === 's') {
                    $idx = (int) $cell->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                $rowCells[$colIndex] = trim($val);
            }

            if (!empty($rowCells)) {
                $hasContent = false;
                $maxCol = max(array_keys($rowCells));
                $fullRow = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $cellVal = $rowCells[$c] ?? '';
                    if ($cellVal !== '') {
                        $hasContent = true;
                    }
                    $fullRow[$c] = $cellVal;
                }
                if ($hasContent) {
                    $rows[] = $fullRow;
                }
            }
        }

        $zip->close();
        return $rows;
    }

    /**
     * Convertit une référence de cellule ('A1', 'B2', 'AA5') en index de colonne 0-based
     */
    private function columnRefToIndex(string $cellRef): int
    {
        preg_match('/^([A-Z]+)/i', $cellRef, $matches);
        if (empty($matches[1])) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $len = strlen($letters);
        $index = 0;
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $index - 1);
    }
}
