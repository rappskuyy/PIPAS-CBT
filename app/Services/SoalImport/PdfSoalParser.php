<?php

namespace App\Services\SoalImport;

use InvalidArgumentException;

class PdfSoalParser
{
    /**
     * Extract text from a PDF file and parse numbered questions.
     *
     * @return array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>
     */
    public function parse(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false || ! str_starts_with(ltrim($raw), '%PDF')) {
            throw new InvalidArgumentException('File yang diunggah bukan file PDF yang valid.');
        }

        $text = $this->extractTextFromPdf($raw);
        if (trim($text) === '') {
            throw new InvalidArgumentException('Tidak ada teks yang dapat dibaca dari file PDF ini (kemungkinan PDF berupa gambar/scan).');
        }

        $questions = $this->parseText($text);
        if ($questions === []) {
            throw new InvalidArgumentException('Format soal pada PDF tidak dikenali. Gunakan penomoran seperti "1. Pertanyaan..." dengan opsi "A. ...", "B. ...", dll.');
        }

        return $questions;
    }

    /**
     * Parse plain extracted text into structured MC / Essay questions.
     *
     * @return array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>
     */
    public function parseText(string $text): array
    {
        $normalized = preg_replace("/\r\n|\r/", "\n", $text) ?? $text;
        $lines = array_map(static fn (string $line): string => trim($line), explode("\n", $normalized));

        // Extract trailing answer key section if present (e.g. "Kunci Jawaban:\n1. A\n2. B")
        $trailingAnswerKeys = [];
        $answerSectionIdx = null;
        $lineCount = count($lines);
        for ($i = $lineCount - 1; $i >= 0; $i--) {
            if (preg_match('/^(?:kunci\s*jawaban|kunci|answer\s*key)\s*:?\s*$/i', $lines[$i])) {
                $candidateSection = array_slice($lines, $i + 1);
                $extracted = $this->extractNumberedAnswerKeyMap($candidateSection);
                if ($extracted !== []) {
                    $trailingAnswerKeys = $extracted;
                    $answerSectionIdx = $i;
                    break;
                }
            }
        }

        if ($answerSectionIdx !== null) {
            $lines = array_slice($lines, 0, $answerSectionIdx);
        }

        // Split lines into numbered question blocks
        $blocks = [];
        $currentNumber = null;
        $currentLines = [];

        foreach ($lines as $line) {
            if ($line === '') {
                continue;
            }

            if (preg_match('/^(?:(?:soal|no\.?)\s*)?(\d{1,3})\s*[\.\):]\s*(.+)$/i', $line, $m)) {
                if ($currentLines !== []) {
                    $blocks[] = [
                        'number' => $currentNumber,
                        'lines' => $currentLines,
                    ];
                }
                $currentNumber = (int) $m[1];
                $currentLines = [trim($m[2])];
            } elseif (preg_match('/^(?:soal|no\.?)\s*(\d{1,3})\s*$/i', $line, $m)) {
                if ($currentLines !== []) {
                    $blocks[] = [
                        'number' => $currentNumber,
                        'lines' => $currentLines,
                    ];
                }
                $currentNumber = (int) $m[1];
                $currentLines = [];
            } elseif ($currentNumber !== null) {
                $currentLines[] = $line;
            }
        }

        if ($currentLines !== []) {
            $blocks[] = [
                'number' => $currentNumber,
                'lines' => $currentLines,
            ];
        }

        $questions = [];
        foreach ($blocks as $block) {
            $parsed = $this->parseQuestionBlock($block['lines'], $trailingAnswerKeys[$block['number']] ?? null);
            if ($parsed !== null) {
                $questions[] = $parsed;
            }
        }

        return $questions;
    }

    /**
     * Extract readable text from PDF streams (supports FlateDecode + ToUnicode CMap).
     */
    public function extractTextFromPdf(string $pdfContent): string
    {
        $streams = $this->extractStreams($pdfContent);
        $cmap = [];

        foreach ($streams as $streamData) {
            if (str_contains($streamData, 'beginbfchar') || str_contains($streamData, 'beginbfrange')) {
                $cmap = $this->parseToUnicodeCmap($streamData) + $cmap;
            }
        }

        $chunks = [];
        foreach ($streams as $streamData) {
            if (! str_contains($streamData, 'BT') || ! str_contains($streamData, 'ET')) {
                continue;
            }

            $extracted = $this->extractTextFromContentStream($streamData, $cmap);
            if (trim($extracted) !== '') {
                $chunks[] = $extracted;
            }
        }

        return implode("\n", $chunks);
    }

    /**
     * @return array<int, string>
     */
    private function extractStreams(string $pdfContent): array
    {
        $streams = [];
        $pattern = '/<<(.*?)>>\s*stream\r?\n(.*?)\r?\nendstream/s';

        if (preg_match_all($pattern, $pdfContent, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $dict = $match[1];
                $data = $match[2];

                if (stripos($dict, '/FlateDecode') !== false) {
                    $decoded = @gzuncompress($data);
                    if ($decoded === false) {
                        $decoded = @gzinflate($data);
                    }
                    if ($decoded === false && strlen($data) > 2) {
                        $decoded = @gzinflate(substr($data, 2));
                    }
                    if ($decoded !== false) {
                        $streams[] = $decoded;
                    }
                } else {
                    $streams[] = $data;
                }
            }
        }

        return $streams;
    }

    /**
     * @return array<string, string>
     */
    private function parseToUnicodeCmap(string $cmapStream): array
    {
        $map = [];

        if (preg_match_all('/beginbfchar\s*(.*?)\s*endbfchar/s', $cmapStream, $sections)) {
            foreach ($sections[1] as $section) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $section, $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $pair) {
                        $src = strtoupper($pair[1]);
                        $dst = $this->decodeHexUtf16($pair[2]);
                        if ($dst !== '') {
                            $map[$src] = $dst;
                        }
                    }
                }
            }
        }

        if (preg_match_all('/beginbfrange\s*(.*?)\s*endbfrange/s', $cmapStream, $sections)) {
            foreach ($sections[1] as $section) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $section, $ranges, PREG_SET_ORDER)) {
                    foreach ($ranges as $range) {
                        $start = hexdec($range[1]);
                        $end = hexdec($range[2]);
                        $dstStart = hexdec($range[3]);
                        $padLen = strlen($range[1]);

                        if (($end - $start) > 512) {
                            continue;
                        }

                        for ($code = $start; $code <= $end; $code++) {
                            $srcHex = strtoupper(str_pad(dechex((int) $code), $padLen, '0', STR_PAD_LEFT));
                            $dstCode = (int) ($dstStart + ($code - $start));
                            $map[$srcHex] = mb_chr($dstCode, 'UTF-8') ?: '';
                        }
                    }
                }
            }
        }

        return $map;
    }

    /**
     * @param  array<string, string>  $cmap
     */
    private function extractTextFromContentStream(string $stream, array $cmap): string
    {
        if (! preg_match_all('/\bBT\b(.*?)\bET\b/s', $stream, $btMatches)) {
            return '';
        }

        $output = '';
        foreach ($btMatches[1] as $block) {
            $lines = preg_split("/\r\n|\r|\n/", $block) ?: [];
            $lastY = null;

            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                // Track vertical text positioning to insert newlines cleanly
                if (preg_match('/(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+Td\b/i', $line, $td)) {
                    if (abs((float) $td[2]) > 2.0) {
                        $output .= "\n";
                    }
                } elseif (preg_match('/(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+TD\b/', $line, $td)) {
                    if (abs((float) $td[2]) > 2.0) {
                        $output .= "\n";
                    }
                } elseif (preg_match('/(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+Tm\b/', $line, $tm)) {
                    $y = (float) $tm[2];
                    if ($lastY !== null && abs($y - $lastY) > 2.0) {
                        $output .= "\n";
                    }
                    $lastY = $y;
                } elseif (preg_match('/\bT\*\b/', $line)) {
                    $output .= "\n";
                }

                // Extract TJ arrays: [(...) -120 (...)] TJ
                if (preg_match_all('/\[(.*?)\]\s*TJ\b/s', $line, $tjMatches)) {
                    foreach ($tjMatches[1] as $arrayBody) {
                        $output .= $this->decodeTjArray($arrayBody, $cmap);
                    }
                }

                // Extract Tj / ' / " string operators
                if (preg_match_all('/(\((?:\\\\.|[^\\\\()])*\)|<[0-9A-Fa-f\s]+>)\s*(?:Tj|\'|")/s', $line, $strMatches)) {
                    foreach ($strMatches[1] as $token) {
                        if (str_starts_with($token, "'") || str_ends_with($line, "'")) {
                            $output .= "\n";
                        }
                        $output .= $this->decodePdfStringToken($token, $cmap);
                    }
                }
            }

            $output .= "\n";
        }

        return html_entity_decode($output, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * @param  array<string, string>  $cmap
     */
    private function decodeTjArray(string $arrayBody, array $cmap): string
    {
        $result = '';
        $pattern = '/(\((?:\\\\.|[^\\\\()])*\)|<[0-9A-Fa-f\s]+>|-?\d+(?:\.\d+)?)/s';
        if (preg_match_all($pattern, $arrayBody, $tokens)) {
            foreach ($tokens[1] as $token) {
                if (str_starts_with($token, '(') || str_starts_with($token, '<')) {
                    $result .= $this->decodePdfStringToken($token, $cmap);
                } elseif (is_numeric($token) && (float) $token < -120) {
                    $result .= ' ';
                }
            }
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $cmap
     */
    private function decodePdfStringToken(string $token, array $cmap): string
    {
        if (str_starts_with($token, '(') && str_ends_with($token, ')')) {
            $inner = substr($token, 1, -1);

            $inner = preg_replace_callback('/\\\\([0-7]{1,3})/', static function (array $m): string {
                return chr((int) octdec($m[1]));
            }, $inner) ?? $inner;

            $inner = strtr($inner, [
                '\\n' => "\n",
                '\\r' => "\r",
                '\\t' => "\t",
                '\\b' => "\x08",
                '\\f' => "\f",
                '\\(' => '(',
                '\\)' => ')',
                '\\\\' => '\\',
            ]);

            if (! mb_check_encoding($inner, 'UTF-8')) {
                $converted = @iconv('Windows-1252', 'UTF-8//IGNORE', $inner);
                if ($converted !== false) {
                    return $converted;
                }
            }

            return $inner;
        }

        if (str_starts_with($token, '<') && str_ends_with($token, '>')) {
            $hex = strtoupper(preg_replace('/\s+/', '', substr($token, 1, -1)) ?? '');
            if ($hex === '') {
                return '';
            }

            if ($cmap !== []) {
                // Try 4-char or 2-char glyph codes against CMap
                $chunkLen = isset($cmap[substr($hex, 0, 4)]) ? 4 : 2;
                $decoded = '';
                $len = strlen($hex);
                for ($i = 0; $i < $len; $i += $chunkLen) {
                    $code = substr($hex, $i, $chunkLen);
                    if (isset($cmap[$code])) {
                        $decoded .= $cmap[$code];
                    } else {
                        $decoded .= $this->decodeHexUtf16($code);
                    }
                }

                return $decoded;
            }

            return $this->decodeHexUtf16($hex);
        }

        return '';
    }

    private function decodeHexUtf16(string $hex): string
    {
        if (strlen($hex) % 2 !== 0) {
            $hex .= '0';
        }

        $bin = @hex2bin($hex);
        if ($bin === false) {
            return '';
        }

        if (str_starts_with($bin, "\xFE\xFF")) {
            return @iconv('UTF-16BE', 'UTF-8//IGNORE', substr($bin, 2)) ?: '';
        }

        if (strlen($bin) >= 2 && strlen($bin) % 2 === 0 && str_contains($bin, "\x00")) {
            return @iconv('UTF-16BE', 'UTF-8//IGNORE', $bin) ?: '';
        }

        return @iconv('Windows-1252', 'UTF-8//IGNORE', $bin) ?: '';
    }

    /**
     * @param  array<int, string>  $lines
     * @return array<int, string>
     */
    private function extractNumberedAnswerKeyMap(array $lines): array
    {
        $joined = implode(' ', $lines);
        $keys = [];
        if (preg_match_all('/\b(\d{1,3})\s*[\.\):\-]\s*([A-E])\b/i', $joined, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $keys[(int) $m[1]] = strtoupper($m[2]);
            }
        }

        return $keys;
    }

    /**
     * @param  array<int, string>  $lines
     * @return array{question: string, type: string, options: array<int, string>, correct_answer: ?string}|null
     */
    private function parseQuestionBlock(array $lines, ?string $fallbackKey): ?array
    {
        // Expand single lines that contain multiple options (e.g. "A. Satu   B. Dua   C. Tiga")
        $expandedLines = [];
        foreach ($lines as $line) {
            $parts = preg_split('/\s{2,}(?=(?:\(?[A-E]\)?[\.\):]\s+))/i', $line) ?: [$line];
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $expandedLines[] = $part;
                }
            }
        }

        $questionLines = [];
        $options = [];
        $inlineKey = null;
        $currentOptionLetter = null;

        foreach ($expandedLines as $line) {
            if (preg_match('/^(?:kunci\s*jawaban|kunci|jawaban\s*benar|jawaban|answer|jawab)\s*[:\-]\s*(.+)$/i', $line, $m)) {
                $inlineKey = trim($m[1]);
                $currentOptionLetter = null;

                continue;
            }

            if (preg_match('/^\(?([A-E])\)?[\.\):]\s*(.+)$/i', $line, $m)) {
                $letter = strtoupper($m[1]);
                $options[$letter] = trim($m[2]);
                $currentOptionLetter = $letter;

                continue;
            }

            if ($currentOptionLetter !== null) {
                $options[$currentOptionLetter] .= ' '.$line;
            } else {
                $questionLines[] = $line;
            }
        }

        $questionText = trim(implode("\n", $questionLines));
        if ($questionText === '') {
            return null;
        }

        ksort($options);
        $optionList = array_values($options);
        $answerKey = $inlineKey ?? $fallbackKey;

        return SoalImportService::normalizeQuestion(
            $questionText,
            count($optionList) >= 2 ? 'mc' : 'essay',
            $optionList,
            $answerKey
        );
    }
}
