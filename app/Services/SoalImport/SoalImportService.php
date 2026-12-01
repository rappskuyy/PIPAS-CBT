<?php

namespace App\Services\SoalImport;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class SoalImportService
{
    public function __construct(
        private readonly PdfSoalParser $pdfParser,
        private readonly SpreadsheetSoalParser $spreadsheetParser,
        private readonly GoogleFormSoalParser $googleFormParser,
    ) {}

    /**
     * Parse questions from the requested import source.
     *
     * @return array{
     *     title: ?string,
     *     questions: array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>,
     *     warnings: array<int, string>
     * }
     */
    public function import(string $source, ?UploadedFile $file = null, ?string $gformUrl = null): array
    {
        return match ($source) {
            'pdf' => $this->importFromPdf($file),
            'spreadsheet' => $this->importFromSpreadsheet($file),
            'gform' => $this->importFromGoogleForm($gformUrl),
            default => throw new InvalidArgumentException('Sumber impor soal tidak dikenali.'),
        };
    }

    /**
     * Normalize a single parsed question to match the SoalUjian schema.
     *
     * @param  array<int, string>  $options
     * @return array{question: string, type: string, options: array<int, string>, correct_answer: ?string}
     */
    public static function normalizeQuestion(
        string $question,
        string $type = 'mc',
        array $options = [],
        ?string $correctAnswer = null
    ): array {
        $cleanQuestion = trim(preg_replace("/\r\n|\r/", "\n", $question) ?? $question);

        $cleanOptions = array_values(array_filter(
            array_map(static fn ($opt): string => trim((string) $opt), $options),
            static fn (string $opt): bool => $opt !== ''
        ));

        $normalizedType = strtolower(trim($type));
        if (in_array($normalizedType, ['esai', 'essay', 'uraian', 'isian', 'short_answer', 'paragraph'], true)) {
            $resolvedType = 'essay';
        } elseif (in_array($normalizedType, ['mc', 'pg', 'pilihan ganda', 'pilihan_ganda', 'multiple_choice', 'multiple choice'], true)) {
            $resolvedType = count($cleanOptions) >= 2 ? 'mc' : 'essay';
        } else {
            $resolvedType = count($cleanOptions) >= 2 ? 'mc' : 'essay';
        }

        if ($resolvedType === 'essay') {
            return [
                'question' => $cleanQuestion,
                'type' => 'essay',
                'options' => [],
                'correct_answer' => null,
            ];
        }

        return [
            'question' => $cleanQuestion,
            'type' => 'mc',
            'options' => $cleanOptions,
            'correct_answer' => self::resolveAnswerKey($correctAnswer, $cleanOptions),
        ];
    }

    /**
     * Resolve an answer key (letter A-E or exact/case-insensitive option text) into exact option text.
     *
     * @param  array<int, string>  $options
     */
    public static function resolveAnswerKey(?string $rawKey, array $options): ?string
    {
        $key = trim((string) $rawKey);
        if ($key === '') {
            return null;
        }

        foreach ($options as $option) {
            if ($option === $key) {
                return $option;
            }
        }

        foreach ($options as $option) {
            if (mb_strtolower($option) === mb_strtolower($key)) {
                return $option;
            }
        }

        if (preg_match('/^(?:opsi|pilihan|jawaban|option)?\s*\(?([A-E])\)?[\.\):]?$/i', $key, $matches)) {
            $index = ord(strtoupper($matches[1])) - ord('A');
            if (isset($options[$index])) {
                return $options[$index];
            }
        }

        return $key;
    }

    /**
     * @return array{title: ?string, questions: array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>, warnings: array<int, string>}
     */
    private function importFromPdf(?UploadedFile $file): array
    {
        if (! $file) {
            throw new InvalidArgumentException('Silakan pilih file PDF terlebih dahulu.');
        }

        $questions = $this->pdfParser->parse($file->getRealPath());
        $warnings = $this->collectAnswerKeyWarnings($questions);

        return [
            'title' => null,
            'questions' => $questions,
            'warnings' => $warnings,
        ];
    }

    /**
     * @return array{title: ?string, questions: array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>, warnings: array<int, string>}
     */
    private function importFromSpreadsheet(?UploadedFile $file): array
    {
        if (! $file) {
            throw new InvalidArgumentException('Silakan pilih file spreadsheet (.xlsx, .csv, atau .ods) terlebih dahulu.');
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
        $questions = $this->spreadsheetParser->parse($file->getRealPath(), $extension);
        $warnings = $this->collectAnswerKeyWarnings($questions);

        return [
            'title' => null,
            'questions' => $questions,
            'warnings' => $warnings,
        ];
    }

    /**
     * @return array{title: ?string, questions: array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>, warnings: array<int, string>}
     */
    private function importFromGoogleForm(?string $gformUrl): array
    {
        $url = trim((string) $gformUrl);
        if ($url === '') {
            throw new InvalidArgumentException('Silakan masukkan URL Google Form terlebih dahulu.');
        }

        $result = $this->googleFormParser->parse($url);
        $warnings = $this->collectAnswerKeyWarnings($result['questions']);

        return [
            'title' => $result['title'],
            'questions' => $result['questions'],
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>  $questions
     * @return array<int, string>
     */
    private function collectAnswerKeyWarnings(array $questions): array
    {
        $missingKeyCount = 0;
        foreach ($questions as $q) {
            if ($q['type'] === 'mc' && ($q['correct_answer'] === null || $q['correct_answer'] === '')) {
                $missingKeyCount++;
            }
        }

        if ($missingKeyCount === 0) {
            return [];
        }

        return [
            "{$missingKeyCount} soal pilihan ganda belum memiliki kunci jawaban. Silakan lengkapi kunci jawaban di daftar soal sebelum menyimpan.",
        ];
    }
}
