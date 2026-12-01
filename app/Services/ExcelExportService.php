<?php

namespace App\Services;

use Illuminate\Support\Facades\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ExcelExportService
{
    public const STYLE_DEFAULT = 0;
    public const STYLE_TITLE = 1;
    public const STYLE_SUBTITLE = 2;
    public const STYLE_GROUP = 3;
    public const STYLE_HEADER = 4;
    public const STYLE_CELL = 5;
    public const STYLE_CELL_CENTER = 6;
    public const STYLE_CELL_DECIMAL = 7;
    public const STYLE_CELL_INT = 8;
    public const STYLE_TOTAL = 9;
    public const STYLE_BAD = 10;
    public const STYLE_GOOD = 11;

    /**
     * Génère un fichier .xlsx réel multi-feuilles dans un chemin temporaire.
     *
     * Chaque feuille dans $sheets est un tableau :
     * [
     *   'name'   => 'Nom Feuille',
     *   'rows'   => [ [ ['v' => 'val', 's' => self::STYLE_HEADER, 't' => 's'|'n'], ... ], ... ],
     *   'merges' => [ 'A1:G1', ... ], // optionnel
     *   'widths' => [ 1 => 15, 2 => 30 ], // 1-based col index => largeur, optionnel
     * ]
     */
    public function generateXlsx(array $sheets): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Extension PHP ZipArchive requise pour la génération Excel (.xlsx).');
        }

        if (empty($sheets)) {
            $sheets = [['name' => 'Feuille1', 'rows' => [[['v' => '']]]]];
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'mocas_xlsx_');
        $xlsxPath = $tmpBase . '.xlsx';
        @unlink($tmpBase);

        $zip = new ZipArchive();
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Impossible de créer l'archive XLSX.");
        }

        $normalizedSheets = $this->normalizeSheetNames($sheets);

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml(count($normalizedSheets)));
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml($normalizedSheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml(count($normalizedSheets)));
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());

        foreach ($normalizedSheets as $idx => $sheet) {
            $sheetNum = $idx + 1;
            $zip->addFromString("xl/worksheets/sheet{$sheetNum}.xml", $this->buildWorksheetXml($sheet));
        }

        $zip->close();

        return $xlsxPath;
    }

    /**
     * Génère et retourne une réponse HTTP de téléchargement .xlsx puis supprime le fichier temporaire.
     */
    public function download(string $filename, array $sheets): BinaryFileResponse
    {
        $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);
        if (!str_ends_with(strtolower($safeFilename), '.xlsx')) {
            $safeFilename .= '.xlsx';
        }

        $path = $this->generateXlsx($sheets);

        return Response::download($path, $safeFilename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Helper rapide pour créer une cellule typée.
     */
    public static function cell(mixed $value, int $style = self::STYLE_CELL, ?string $type = null): array
    {
        if ($type === null) {
            $type = (is_int($value) || is_float($value)) ? 'n' : 's';
        }

        return [
            'v' => $value ?? '',
            's' => $style,
            't' => $type,
        ];
    }

    /**
     * Construit les lignes d'en-tête officiel bilingue MINESEC en haut d'une feuille Excel.
     *
     * @return array{rows: array, merges: array}
     */
    public static function buildOfficialHeaderRows(mixed $school, string $documentTitle, int $colCount, ?string $academicYear = null): array
    {
        $hdr = OfficialHeaderService::build($school, $academicYear);
        $lastCol = self::columnLetter(max(1, $colCount));
        $midCol = max(1, (int) floor($colCount / 2));
        $leftEndCol = self::columnLetter($midCol);
        $rightStartCol = self::columnLetter(min($colCount, $midCol + 1));

        $rows = [];
        $merges = [];

        $addSplitRow = function (string $leftText, string $rightText, int $style = self::STYLE_SUBTITLE) use (&$rows, &$merges, $colCount, $midCol, $leftEndCol, $rightStartCol, $lastCol) {
            $row = array_fill(0, $colCount, self::cell('', $style, 's'));
            $row[0] = self::cell($leftText, $style, 's');
            if ($colCount > 1 && $midCol < $colCount) {
                $row[$midCol] = self::cell($rightText, $style, 's');
                $rowIndex = count($rows) + 1;
                if ($midCol > 1) {
                    $merges[] = "A{$rowIndex}:{$leftEndCol}{$rowIndex}";
                }
                if ($midCol + 1 < $colCount) {
                    $merges[] = "{$rightStartCol}{$rowIndex}:{$lastCol}{$rowIndex}";
                }
            }
            $rows[] = $row;
        };

        $addSplitRow('RÉPUBLIQUE DU CAMEROUN — Paix – Travail – Patrie', 'REPUBLIC OF CAMEROON — Peace – Work – Fatherland', self::STYLE_TITLE);
        $addSplitRow('MINISTÈRE DES ENSEIGNEMENTS SECONDAIRES', 'MINISTRY OF SECONDARY EDUCATION', self::STYLE_SUBTITLE);

        if ($hdr['region_fr'] !== '' || $hdr['region_en'] !== '') {
            $addSplitRow(
                'DÉLÉGATION RÉGIONALE DES ENSEIGNEMENTS SECONDAIRES ' . $hdr['region_fr'],
                'REGIONAL DELEGATION OF SECONDARY EDUCATION OF ' . $hdr['region_en'],
                self::STYLE_SUBTITLE
            );
        }

        if ($hdr['dept_fr'] !== '' || $hdr['dept_en'] !== '') {
            $addSplitRow(
                'DÉLÉGATION DÉPARTEMENTALE ' . $hdr['dept_fr'],
                'DIVISIONAL DELEGATION OF ' . $hdr['dept_en'],
                self::STYLE_SUBTITLE
            );
        }

        $addSplitRow($hdr['school_name_fr'], $hdr['school_name_en'], self::STYLE_TITLE);

        $metaLeft = trim(implode(' | ', array_filter([
            $hdr['contacts'] !== '' ? 'Tél : ' . $hdr['contacts'] : null,
            'Année Scolaire ' . $hdr['academic_year'],
            $hdr['code'] !== '' ? 'Matricule : ' . $hdr['code'] : null,
        ])));
        $metaRight = trim(implode(' | ', array_filter([
            $hdr['contacts'] !== '' ? 'Tel: ' . $hdr['contacts'] : null,
            'School Year ' . $hdr['academic_year'],
            $hdr['code'] !== '' ? 'Matricule : ' . $hdr['code'] : null,
        ])));
        $addSplitRow($metaLeft, $metaRight, self::STYLE_SUBTITLE);

        // Ligne titre du document fusionnée sur toute la largeur
        $titleRow = array_fill(0, $colCount, self::cell('', self::STYLE_HEADER, 's'));
        $titleRow[0] = self::cell($documentTitle, self::STYLE_HEADER, 's');
        $titleIdx = count($rows) + 1;
        if ($colCount > 1) {
            $merges[] = "A{$titleIdx}:{$lastCol}{$titleIdx}";
        }
        $rows[] = $titleRow;

        // Ligne vide de séparation
        $rows[] = [self::cell('', self::STYLE_DEFAULT, 's')];

        return ['rows' => $rows, 'merges' => $merges];
    }

    public static function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = (int) (($index - 1) / 26);
        }
        return $letter ?: 'A';
    }

    private function normalizeSheetNames(array $sheets): array
    {
        $used = [];
        $result = [];

        foreach ($sheets as $idx => $sheet) {
            $rawName = (string) ($sheet['name'] ?? ('Feuille' . ($idx + 1)));
            $clean = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', ' ', $rawName);
            $clean = trim(preg_replace('/\s+/', ' ', (string) $clean));
            if ($clean === '') {
                $clean = 'Feuille' . ($idx + 1);
            }
            $base = mb_substr($clean, 0, 31, 'UTF-8');
            $candidate = $base;
            $counter = 2;

            while (in_array(mb_strtolower($candidate, 'UTF-8'), $used, true)) {
                $suffix = ' (' . $counter . ')';
                $candidate = mb_substr($base, 0, 31 - mb_strlen($suffix, 'UTF-8'), 'UTF-8') . $suffix;
                $counter++;
            }

            $used[] = mb_strtolower($candidate, 'UTF-8');
            $sheet['name'] = $candidate;
            $result[] = $sheet;
        }

        return $result;
    }

    private function buildContentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(array $sheets): string
    {
        $sheetNodes = '';
        foreach ($sheets as $idx => $sheet) {
            $id = $idx + 1;
            $name = $this->xmlEscape($sheet['name']);
            $sheetNodes .= '<sheet name="' . $name . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetNodes . '</sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $styleId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId' . $styleId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0"/>'
            . '</numFmts>'
            . '<fonts count="6">'
            . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><sz val="9"/><color rgb="FF334155"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF991B1B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF065F46"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="7">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF059669"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFD1FAE5"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="12">'
            // 0: DEFAULT
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: TITLE
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 2: SUBTITLE
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 3: GROUP
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 4: HEADER
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 5: CELL
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 6: CELL_CENTER
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 7: CELL_DECIMAL
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 8: CELL_INT
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 9: TOTAL
            . '<xf numFmtId="0" fontId="5" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 10: BAD
            . '<xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 11: GOOD
            . '<xf numFmtId="0" fontId="5" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function buildWorksheetXml(array $sheet): string
    {
        $rows = $sheet['rows'] ?? [];
        $explicitWidths = $sheet['widths'] ?? [];
        $merges = $sheet['merges'] ?? [];

        $colWidths = [];
        $sheetData = '';

        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $rowXml = '<row r="' . $rowNum . '">';

            foreach (array_values($row) as $cIdx => $cellInput) {
                $colNum = $cIdx + 1;
                $colLetter = self::columnLetter($colNum);
                $ref = $colLetter . $rowNum;

                if (is_array($cellInput) && array_key_exists('v', $cellInput)) {
                    $val = $cellInput['v'];
                    $style = (int) ($cellInput['s'] ?? self::STYLE_CELL);
                    $type = $cellInput['t'] ?? ((is_int($val) || is_float($val)) ? 'n' : 's');
                } else {
                    $val = $cellInput;
                    $style = self::STYLE_CELL;
                    $type = (is_int($val) || is_float($val)) ? 'n' : 's';
                }

                // Calcul automatique largeur de colonne hors lignes fusionnées
                if (!$this->isCellInWideMerge($rowNum, $colNum, $merges)) {
                    $len = mb_strlen((string) $val, 'UTF-8');
                    $colWidths[$colNum] = max($colWidths[$colNum] ?? 10, min(48, $len + 4));
                }

                if ($type === 'n' && is_numeric($val)) {
                    $rowXml .= '<c r="' . $ref . '" s="' . $style . '"><v>' . $val . '</v></c>';
                } else {
                    $strVal = $this->xmlEscape((string) $val);
                    $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . $strVal . '</t></is></c>';
                }
            }

            $rowXml .= '</row>';
            $sheetData .= $rowXml;
        }

        // Application des largeurs explicites si fournies
        foreach ($explicitWidths as $colIdx => $w) {
            $colWidths[(int) $colIdx] = $w;
        }
        ksort($colWidths);

        $colsXml = '';
        if (!empty($colWidths)) {
            $colsXml = '<cols>';
            foreach ($colWidths as $colIdx => $w) {
                $colsXml .= '<col min="' . $colIdx . '" max="' . $colIdx . '" width="' . $w . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $mergeXml = '';
        if (!empty($merges)) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $m) {
                $mergeXml .= '<mergeCell ref="' . $this->xmlEscape($m) . '"/>';
            }
            $mergeXml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>' . $sheetData . '</sheetData>'
            . $mergeXml
            . '</worksheet>';
    }

    private function isCellInWideMerge(int $rowNum, int $colNum, array $merges): bool
    {
        foreach ($merges as $range) {
            if (!preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $range, $m)) {
                continue;
            }
            $r1 = (int) $m[2];
            $r2 = (int) $m[4];
            if ($rowNum >= $r1 && $rowNum <= $r2 && $m[1] !== $m[3]) {
                return true;
            }
        }
        return false;
    }

    private function xmlEscape(string $value): string
    {
        // Supprimer les caractères de contrôle XML invalides (0x00-0x08, 0x0B, 0x0C, 0x0E-0x1F)
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
