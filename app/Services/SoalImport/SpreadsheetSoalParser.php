<?php

namespace App\Services\SoalImport;

use DOMDocument;
use DOMXPath;
use InvalidArgumentException;
use SimpleXMLElement;
use ZipArchive;

class SpreadsheetSoalParser
{
    /**
     * Parse questions from a spreadsheet file (.csv, .tsv, .txt, .xlsx, .ods, or HTML/XML .xls).
     *
     * @return array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>
     */
    public function parse(string $filePath, string $extension): array
    {
        $ext = strtolower(trim($extension));

        $rows = match ($ext) {
            'csv', 'tsv', 'txt' => $this->readCsvRows($filePath),
            'xlsx' => $this->readXlsxRows($filePath),
            'ods' => $this->readOdsRows($filePath),
            'xls' => $this->readLegacyXlsRows($filePath),
            default => throw new InvalidArgumentException("Format spreadsheet '.{$ext}' belum didukung. Gunakan .xlsx, .csv, atau .ods."),
        };

        $rows = array_values(array_filter($rows, function (array $row): bool {
            foreach ($row as $cell) {
                if (trim((string) $cell) !== '') {
                    return true;
                }
            }

            return false;
        }));

        if (count($rows) === 0) {
            throw new InvalidArgumentException('File spreadsheet kosong atau tidak berisi baris data.');
        }

        $questions = $this->mapRowsToQuestions($rows);

        if (count($questions) === 0) {
            throw new InvalidArgumentException('Tidak ada soal valid yang ditemukan di spreadsheet. Pastikan ada kolom Pertanyaan/Soal beserta Opsi A-D dan Kunci Jawaban.');
        }

        return $questions;
    }

    /**
     * Generate a styled, ready-to-use .xlsx template binary string.
     */
    public function generateXlsxTemplate(): string
    {
        $templateRows = [
            ['No', 'Pertanyaan', 'Tipe', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'Kunci Jawaban'],
            ['1', 'Perubahan wujud zat dari padat langsung menjadi gas disebut...', 'Pilihan Ganda', 'Mencair', 'Menyublim', 'Mengembun', 'Membeku', 'Mengkristal', 'B'],
            ['2', 'Simbol kimia untuk senyawa air adalah...', 'Pilihan Ganda', 'H2O', 'CO2', 'O2', 'NaCl', '', 'A'],
            ['3', 'Jelaskan perbedaan campuran homogen dan heterogen beserta masing-masing 2 contoh!', 'Esai', '', '', '', '', '', ''],
        ];

        $guideRows = [
            ['Kolom / Aturan', 'Penjelasan Pengisian'],
            ['Sheet yang Dibaca', 'Sistem hanya membaca sheet pertama ("Template Soal"). Jangan menghapus baris header pada baris 1.'],
            ['No', 'Nomor urut soal (opsional, hanya untuk kerapian tampilan).'],
            ['Pertanyaan', 'Wajib diisi dengan teks soal lengkap.'],
            ['Tipe', 'Isi "Pilihan Ganda" (atau mc / pg) untuk pilihan ganda, atau "Esai" (atau essay) untuk soal uraian.'],
            ['Opsi A - Opsi E', 'Isi pilihan jawaban untuk Pilihan Ganda (minimal 2 opsi; Opsi E boleh dikosongkan jika hanya A-D). Kosongkan semua opsi jika Esai.'],
            ['Kunci Jawaban', 'Isi huruf opsi (contoh: B) atau teks persis dari salah satu opsi (contoh: Menyublim). Kosongkan jika Esai.'],
        ];

        $tempFile = tempnam(sys_get_temp_dir(), 'pipas_tpl_');
        if ($tempFile === false) {
            throw new InvalidArgumentException('Gagal membuat file template sementara.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempFile);
            throw new InvalidArgumentException('Gagal membuat arsip template XLSX.');
        }

        $sharedStrings = [];
        $sharedIndexMap = [];
        $internString = static function (string $text) use (&$sharedStrings, &$sharedIndexMap): int {
            if (isset($sharedIndexMap[$text])) {
                return $sharedIndexMap[$text];
            }
            $idx = count($sharedStrings);
            $sharedStrings[] = $text;
            $sharedIndexMap[$text] = $idx;

            return $idx;
        };

        $buildSheetRows = function (array $rows, callable $styleResolver, callable $heightResolver) use ($internString): string {
            $xml = '';
            foreach ($rows as $rowIdx => $row) {
                $rowNumber = $rowIdx + 1;
                $height = $heightResolver($rowIdx);
                $cellsXml = '';
                foreach ($row as $colIdx => $value) {
                    $colLetter = $this->indexToColLetters($colIdx);
                    $styleId = $styleResolver($rowIdx, $colIdx);
                    $text = (string) $value;
                    if ($text === '') {
                        $cellsXml .= "<c r=\"{$colLetter}{$rowNumber}\" s=\"{$styleId}\"/>";
                    } else {
                        $sIdx = $internString($text);
                        $cellsXml .= "<c r=\"{$colLetter}{$rowNumber}\" s=\"{$styleId}\" t=\"s\"><v>{$sIdx}</v></c>";
                    }
                }
                $xml .= "<row r=\"{$rowNumber}\" ht=\"{$height}\" customHeight=\"1\">{$cellsXml}</row>";
            }

            return $xml;
        };

        $sheet1RowsXml = $buildSheetRows(
            $templateRows,
            static function (int $rowIdx, int $colIdx): int {
                if ($rowIdx === 0) {
                    return 1;
                }

                return in_array($colIdx, [0, 2, 8], true) ? 2 : 3;
            },
            static fn (int $rowIdx): int => $rowIdx === 0 ? 28 : 42
        );

        $sheet2RowsXml = $buildSheetRows(
            $guideRows,
            static fn (int $rowIdx, int $colIdx): int => $rowIdx === 0 ? 1 : ($colIdx === 0 ? 4 : 3),
            static fn (int $rowIdx): int => $rowIdx === 0 ? 28 : 34
        );

        $sharedStringsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.count($sharedStrings).'" uniqueCount="'.count($sharedStrings).'">';
        foreach ($sharedStrings as $str) {
            $escaped = htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $sharedStringsXml .= "<si><t xml:space=\"preserve\">{$escaped}</t></si>";
        }
        $sharedStringsXml .= '</sst>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="3">'
            .'<font><sz val="11"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF1E1B4B"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF4338CA"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEEF2FF"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFCBD5E1"/></left>'
            .'<right style="thin"><color rgb="FFCBD5E1"/></right>'
            .'<top style="thin"><color rgb="FFCBD5E1"/></top>'
            .'<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="5">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';

        $sheet1Cols = '<cols>'
            .'<col min="1" max="1" width="6" customWidth="1"/>'
            .'<col min="2" max="2" width="52" customWidth="1"/>'
            .'<col min="3" max="3" width="16" customWidth="1"/>'
            .'<col min="4" max="8" width="22" customWidth="1"/>'
            .'<col min="9" max="9" width="20" customWidth="1"/>'
            .'</cols>';

        $sheet2Cols = '<cols>'
            .'<col min="1" max="1" width="26" customWidth="1"/>'
            .'<col min="2" max="2" width="76" customWidth="1"/>'
            .'</cols>';

        $sheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .$sheet1Cols
            ."<sheetData>{$sheet1RowsXml}</sheetData>"
            .'</worksheet>';

        $sheet2 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .$sheet2Cols
            ."<sheetData>{$sheet2RowsXml}</sheetData>"
            .'</worksheet>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            .'</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="Template Soal" sheetId="1" r:id="rId1"/>'
            .'<sheet name="Petunjuk Pengisian" sheetId="2" r:id="rId2"/>'
            .'</sheets>'
            .'</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'<Relationship Id="rId4" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
            .'</Relationships>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/sharedStrings.xml', $sharedStringsXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1);
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2);
        $zip->close();

        $binary = file_get_contents($tempFile);
        @unlink($tempFile);

        if ($binary === false) {
            throw new InvalidArgumentException('Gagal membaca template XLSX.');
        }

        return $binary;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readCsvRows(string $filePath): array
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new InvalidArgumentException('Gagal membaca file CSV.');
        }

        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        $lines = preg_split("/\r\n|\r|\n/", $content) ?: [];
        $firstLine = '';
        foreach ($lines as $line) {
            if (trim($line) !== '') {
                $firstLine = $line;
                break;
            }
        }

        $delimiter = ',';
        if ($firstLine !== '') {
            $counts = [
                ';' => substr_count($firstLine, ';'),
                ',' => substr_count($firstLine, ','),
                "\t" => substr_count($firstLine, "\t"),
            ];
            arsort($counts);
            $topDelimiter = (string) array_key_first($counts);
            if ($counts[$topDelimiter] > 0) {
                $delimiter = $topDelimiter;
            }
        }

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new InvalidArgumentException('Gagal memproses isi CSV.');
        }

        fwrite($stream, $content);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            $rows[] = array_map(static fn ($cell): string => trim((string) $cell), $row);
        }
        fclose($stream);

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readXlsxRows(string $filePath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('File XLSX tidak valid atau rusak.');
        }

        $sharedStrings = $this->parseXlsxSharedStrings($zip);
        $sheetPath = $this->resolveFirstXlsxSheetPath($zip);
        $sheetXml = $zip->getFromName($sheetPath);
        $zip->close();

        if ($sheetXml === false) {
            throw new InvalidArgumentException('Worksheet utama tidak ditemukan di dalam file XLSX.');
        }

        $xml = @simplexml_load_string($sheetXml);
        if ($xml === false) {
            throw new InvalidArgumentException('Isi XML worksheet XLSX tidak dapat dibaca.');
        }

        $xml->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rowNodes = $xml->xpath('//s:sheetData/s:row') ?: $xml->xpath('//sheetData/row') ?: [];

        $rows = [];
        foreach ($rowNodes as $rowNode) {
            $rowValues = [];
            $fallbackIndex = 0;

            foreach ($rowNode->children() as $cell) {
                if ($cell->getName() !== 'c') {
                    continue;
                }

                $attrs = $cell->attributes();
                $ref = isset($attrs['r']) ? (string) $attrs['r'] : '';
                if ($ref !== '' && preg_match('/^([A-Z]+)/i', $ref, $m)) {
                    $colIndex = $this->colLettersToIndex(strtoupper($m[1]));
                } else {
                    $colIndex = $fallbackIndex;
                }
                $fallbackIndex = $colIndex + 1;

                while (count($rowValues) < $colIndex) {
                    $rowValues[] = '';
                }

                $type = isset($attrs['t']) ? (string) $attrs['t'] : '';
                $value = '';

                if ($type === 's') {
                    $idx = (int) ((string) ($cell->v ?? '0'));
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = $this->extractXmlTextNodes($cell->is ?? null);
                } elseif ($type === 'b') {
                    $value = ((string) ($cell->v ?? '')) === '1' ? 'TRUE' : 'FALSE';
                } else {
                    $value = (string) ($cell->v ?? '');
                }

                $rowValues[$colIndex] = trim($value);
            }

            if ($rowValues !== []) {
                $rows[] = $rowValues;
            }
        }

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    private function parseXlsxSharedStrings(ZipArchive $zip): array
    {
        $xmlString = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlString === false) {
            return [];
        }

        $xml = @simplexml_load_string($xmlString);
        if ($xml === false) {
            return [];
        }

        $strings = [];
        foreach ($xml->children() as $si) {
            if ($si->getName() === 'si') {
                $strings[] = $this->extractXmlTextNodes($si);
            }
        }

        return $strings;
    }

    private function extractXmlTextNodes(?SimpleXMLElement $node): string
    {
        if ($node === null) {
            return '';
        }

        $parts = [];
        if ($node->getName() === 't') {
            return (string) $node;
        }

        foreach ($node->children() as $child) {
            if ($child->getName() === 't') {
                $parts[] = (string) $child;
            } else {
                $parts[] = $this->extractXmlTextNodes($child);
            }
        }

        return implode('', $parts);
    }

    private function resolveFirstXlsxSheetPath(ZipArchive $zip): string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml !== false && $relsXml !== false) {
            $wb = @simplexml_load_string($workbookXml);
            $rels = @simplexml_load_string($relsXml);

            if ($wb !== false && $rels !== false) {
                $wb->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $sheets = $wb->xpath('//s:sheets/s:sheet') ?: $wb->xpath('//sheets/sheet') ?: [];

                if ($sheets !== []) {
                    $rAttrs = $sheets[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rId = isset($rAttrs['id']) ? (string) $rAttrs['id'] : '';

                    if ($rId !== '') {
                        foreach ($rels->children() as $rel) {
                            $relAttrs = $rel->attributes();
                            if ((string) ($relAttrs['Id'] ?? '') === $rId) {
                                $target = ltrim((string) ($relAttrs['Target'] ?? ''), '/');
                                if (! str_starts_with($target, 'xl/')) {
                                    $target = 'xl/'.$target;
                                }
                                if ($zip->locateName($target) !== false) {
                                    return $target;
                                }
                            }
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readOdsRows(string $filePath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new InvalidArgumentException('File ODS tidak valid atau rusak.');
        }

        $contentXml = $zip->getFromName('content.xml');
        $zip->close();

        if ($contentXml === false) {
            throw new InvalidArgumentException('Isi spreadsheet ODS (content.xml) tidak ditemukan.');
        }

        $dom = new DOMDocument;
        if (! @$dom->loadXML($contentXml)) {
            throw new InvalidArgumentException('Isi XML file ODS tidak dapat dibaca.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('table', 'urn:oasis:names:tc:opendocument:xmlns:table:1.0');
        $xpath->registerNamespace('text', 'urn:oasis:names:tc:opendocument:xmlns:text:1.0');

        $table = $xpath->query('//table:table')->item(0);
        if (! $table) {
            return [];
        }

        $rows = [];
        $rowNodes = $xpath->query('.//table:table-row', $table);
        if ($rowNodes === false) {
            return [];
        }

        foreach ($rowNodes as $rowNode) {
            $rowValues = [];
            $cellNodes = $xpath->query('./table:table-cell | ./table:covered-table-cell', $rowNode);
            if ($cellNodes === false) {
                continue;
            }

            foreach ($cellNodes as $cellNode) {
                $repeatAttr = $cellNode->attributes?->getNamedItem('number-columns-repeated');
                $repeat = $repeatAttr ? min((int) $repeatAttr->nodeValue, 30) : 1;

                $paragraphs = [];
                $pNodes = $xpath->query('.//text:p', $cellNode);
                if ($pNodes !== false) {
                    foreach ($pNodes as $pNode) {
                        $paragraphs[] = trim((string) $pNode->textContent);
                    }
                }
                $text = trim(implode("\n", array_filter($paragraphs, static fn (string $p): bool => $p !== '')));

                // Avoid expanding trailing empty repeated cells across huge sheets
                if ($text === '' && $repeat > 10) {
                    continue;
                }

                for ($i = 0; $i < $repeat; $i++) {
                    $rowValues[] = $text;
                }
            }

            if (array_filter($rowValues, static fn (string $v): bool => $v !== '') !== []) {
                $rows[] = $rowValues;
            }
        }

        return $rows;
    }

    /**
     * Support HTML-based or SpreadsheetML XML .xls files; reject binary BIFF8 .xls clearly.
     *
     * @return array<int, array<int, string>>
     */
    private function readLegacyXlsRows(string $filePath): array
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new InvalidArgumentException('Gagal membaca file XLS.');
        }

        if (str_starts_with($content, "\xD0\xCF\x11\xE0")) {
            throw new InvalidArgumentException('Format Excel biner lama (.xls) tidak didukung. Silakan simpan ulang file sebagai .xlsx atau .csv.');
        }

        if (stripos($content, '<Workbook') !== false) {
            $dom = new DOMDocument;
            if (@$dom->loadXML($content)) {
                $xpath = new DOMXPath($dom);
                $rows = [];
                foreach ($xpath->query('//*[local-name()="Row"]') ?: [] as $rowNode) {
                    $rowValues = [];
                    foreach ($xpath->query('./*[local-name()="Cell"]', $rowNode) ?: [] as $cellNode) {
                        $rowValues[] = trim((string) $cellNode->textContent);
                    }
                    if ($rowValues !== []) {
                        $rows[] = $rowValues;
                    }
                }

                return $rows;
            }
        }

        if (stripos($content, '<table') !== false || stripos($content, '<tr') !== false) {
            $dom = new DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$content);
            $xpath = new DOMXPath($dom);
            $rows = [];
            foreach ($xpath->query('//tr') ?: [] as $tr) {
                $rowValues = [];
                foreach ($xpath->query('./th|./td', $tr) ?: [] as $td) {
                    $rowValues[] = trim((string) $td->textContent);
                }
                if ($rowValues !== []) {
                    $rows[] = $rowValues;
                }
            }

            return $rows;
        }

        return $this->readCsvRows($filePath);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>
     */
    private function mapRowsToQuestions(array $rows): array
    {
        $headerMap = $this->detectHeaderMap($rows[0]);
        $startIndex = $headerMap !== null ? 1 : 0;

        if ($headerMap === null) {
            $headerMap = $this->guessPositionalMap($rows);
        }

        if ($headerMap === null || ! isset($headerMap['question'])) {
            return [];
        }

        $questions = [];
        $count = count($rows);
        for ($i = $startIndex; $i < $count; $i++) {
            $row = $rows[$i];
            $questionText = trim((string) ($row[$headerMap['question']] ?? ''));
            if ($questionText === '') {
                continue;
            }

            $rawType = isset($headerMap['type']) ? (string) ($row[$headerMap['type']] ?? '') : '';

            $options = [];
            foreach (['opt_a', 'opt_b', 'opt_c', 'opt_d', 'opt_e'] as $optKey) {
                if (isset($headerMap[$optKey])) {
                    $val = trim((string) ($row[$headerMap[$optKey]] ?? ''));
                    if ($val !== '') {
                        $options[] = $val;
                    }
                }
            }

            if ($options === [] && isset($headerMap['options_combined'])) {
                $combined = trim((string) ($row[$headerMap['options_combined']] ?? ''));
                if ($combined !== '') {
                    $parts = preg_split('/\s*[|;\n]\s*/', $combined) ?: [];
                    $options = array_values(array_filter(array_map('trim', $parts), static fn (string $v): bool => $v !== ''));
                }
            }

            $rawAnswer = isset($headerMap['correct_answer']) ? (string) ($row[$headerMap['correct_answer']] ?? '') : null;

            $questions[] = SoalImportService::normalizeQuestion($questionText, $rawType, $options, $rawAnswer);
        }

        return $questions;
    }

    /**
     * @param  array<int, string>  $headerRow
     * @return array<string, int>|null
     */
    private function detectHeaderMap(array $headerRow): ?array
    {
        $map = [];

        foreach ($headerRow as $index => $rawHeader) {
            $normalized = strtolower(trim(preg_replace('/[\s_-]+/', ' ', $rawHeader) ?? $rawHeader));
            if ($normalized === '') {
                continue;
            }

            if (in_array($normalized, ['pertanyaan', 'soal', 'question', 'teks soal', 'isi soal', 'butir soal', 'pertanyaan soal'], true)) {
                $map['question'] ??= $index;
            } elseif (in_array($normalized, ['tipe', 'type', 'jenis', 'jenis soal', 'tipe soal'], true)) {
                $map['type'] ??= $index;
            } elseif (in_array($normalized, ['opsi a', 'pilihan a', 'option a', 'a', 'opsi 1', 'pilihan 1', 'jawaban a'], true)) {
                $map['opt_a'] ??= $index;
            } elseif (in_array($normalized, ['opsi b', 'pilihan b', 'option b', 'b', 'opsi 2', 'pilihan 2', 'jawaban b'], true)) {
                $map['opt_b'] ??= $index;
            } elseif (in_array($normalized, ['opsi c', 'pilihan c', 'option c', 'c', 'opsi 3', 'pilihan 3', 'jawaban c'], true)) {
                $map['opt_c'] ??= $index;
            } elseif (in_array($normalized, ['opsi d', 'pilihan d', 'option d', 'd', 'opsi 4', 'pilihan 4', 'jawaban d'], true)) {
                $map['opt_d'] ??= $index;
            } elseif (in_array($normalized, ['opsi e', 'pilihan e', 'option e', 'e', 'opsi 5', 'pilihan 5', 'jawaban e'], true)) {
                $map['opt_e'] ??= $index;
            } elseif (in_array($normalized, ['opsi', 'pilihan', 'options', 'pilihan jawaban'], true)) {
                $map['options_combined'] ??= $index;
            } elseif (in_array($normalized, ['kunci', 'kunci jawaban', 'jawaban', 'jawaban benar', 'correct answer', 'answer', 'key'], true)) {
                $map['correct_answer'] ??= $index;
            }
        }

        return isset($map['question']) ? $map : null;
    }

    /**
     * Fallback when no header row is present:
     * - [question, opt_a, opt_b, opt_c, opt_d, (opt_e or correct_answer)]
     * - or [question] (essay)
     *
     * @param  array<int, array<int, string>>  $rows
     * @return array<string, int>|null
     */
    private function guessPositionalMap(array $rows): ?array
    {
        $maxCols = max(array_map('count', $rows));
        if ($maxCols < 1) {
            return null;
        }

        if ($maxCols === 1) {
            return ['question' => 0];
        }

        if ($maxCols >= 6) {
            return [
                'question' => 0,
                'opt_a' => 1,
                'opt_b' => 2,
                'opt_c' => 3,
                'opt_d' => 4,
                'correct_answer' => 5,
            ];
        }

        if ($maxCols >= 5) {
            return [
                'question' => 0,
                'opt_a' => 1,
                'opt_b' => 2,
                'opt_c' => 3,
                'opt_d' => 4,
            ];
        }

        return [
            'question' => 0,
            'correct_answer' => 1,
        ];
    }

    private function colLettersToIndex(string $letters): int
    {
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    private function indexToColLetters(int $index): string
    {
        $letters = '';
        $num = $index + 1;
        while ($num > 0) {
            $remainder = ($num - 1) % 26;
            $letters = chr(ord('A') + $remainder).$letters;
            $num = intdiv($num - 1, 26);
        }

        return $letters;
    }
}
