<?php

namespace App\Services\SoalImport;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class GoogleFormSoalParser
{
    /**
     * Fetch and parse questions from a public Google Form URL.
     *
     * @return array{
     *     title: ?string,
     *     questions: array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>
     * }
     */
    public function parse(string $url): array
    {
        $normalizedUrl = $this->validateAndNormalizeUrl($url);

        try {
            $response = Http::timeout(15)
                ->withOptions(['allow_redirects' => ['max' => 5, 'track_redirects' => true]])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Accept-Language' => 'id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
                ])
                ->get($normalizedUrl);
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('Gagal menghubungi URL Google Form: '.$e->getMessage());
        }

        if ($response->failed()) {
            throw new InvalidArgumentException("Google Form tidak dapat diakses (HTTP {$response->status()}). Pastikan tautan benar dan bersifat publik.");
        }

        $effectiveUri = (string) $response->effectiveUri();
        $html = $response->body();

        if (str_contains($effectiveUri, 'accounts.google.com') || str_contains($html, 'accounts.google.com/ServiceLogin')) {
            throw new InvalidArgumentException('Google Form memerlukan login Google sehingga tidak dapat diimpor. Ubah setelan formulir agar dapat diakses siapa saja yang memiliki link.');
        }

        return $this->parseHtml($html);
    }

    /**
     * Parse questions from Google Form HTML containing FB_PUBLIC_LOAD_DATA_.
     *
     * @return array{
     *     title: ?string,
     *     questions: array<int, array{question: string, type: string, options: array<int, string>, correct_answer: ?string}>
     * }
     */
    public function parseHtml(string $html): array
    {
        $payload = $this->extractPublicLoadData($html);
        if ($payload === null) {
            throw new InvalidArgumentException('Data soal tidak ditemukan pada halaman Google Form tersebut. Pastikan URL mengarah ke Google Form yang valid dan terbuka untuk umum.');
        }

        $title = $this->extractFormTitle($payload, $html);
        $items = $payload[1][1] ?? null;

        if (! is_array($items)) {
            throw new InvalidArgumentException('Struktur pertanyaan Google Form tidak ditemukan.');
        }

        $questions = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $itemType = (int) ($item[3] ?? -1);
            // Skip section headers (8), title/description blocks (6), images (11), videos (12)
            if (in_array($itemType, [6, 8, 11, 12], true)) {
                continue;
            }

            $baseTitle = trim((string) ($item[1] ?? ''));
            $description = trim((string) ($item[2] ?? ''));
            if ($baseTitle === '') {
                continue;
            }

            $fullQuestion = $description !== '' ? $baseTitle."\n".$description : $baseTitle;

            // Grid questions (type 7) have multiple sub-rows in $item[4]
            if ($itemType === 7 && isset($item[4]) && is_array($item[4])) {
                foreach ($item[4] as $subItem) {
                    if (! is_array($subItem)) {
                        continue;
                    }
                    $rowLabel = trim((string) ($subItem[3] ?? ''));
                    $subQuestion = $rowLabel !== '' ? $fullQuestion.' - '.$rowLabel : $fullQuestion;
                    $options = $this->extractOptionsFromList($subItem[1] ?? []);
                    $questions[] = SoalImportService::normalizeQuestion(
                        $subQuestion,
                        count($options) >= 2 ? 'mc' : 'essay',
                        $options,
                        null
                    );
                }

                continue;
            }

            $options = [];
            if (in_array($itemType, [2, 3, 4, 5], true)) {
                $rawChoices = $item[4][0][1] ?? [];
                $options = $this->extractOptionsFromList(is_array($rawChoices) ? $rawChoices : []);
            }

            $type = (in_array($itemType, [2, 3, 4, 5], true) && count($options) >= 2) ? 'mc' : 'essay';

            $questions[] = SoalImportService::normalizeQuestion(
                $fullQuestion,
                $type,
                $options,
                null
            );
        }

        if ($questions === []) {
            throw new InvalidArgumentException('Tidak ada pertanyaan yang ditemukan di dalam Google Form tersebut.');
        }

        return [
            'title' => $title,
            'questions' => $questions,
        ];
    }

    private function validateAndNormalizeUrl(string $url): string
    {
        $trimmed = trim($url);
        if (! str_starts_with($trimmed, 'http://') && ! str_starts_with($trimmed, 'https://')) {
            $trimmed = 'https://'.$trimmed;
        }

        $parts = parse_url($trimmed);
        if ($parts === false || empty($parts['host'])) {
            throw new InvalidArgumentException('URL Google Form tidak valid.');
        }

        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '';

        $isGoogleForms = ($host === 'docs.google.com' && str_starts_with($path, '/forms'))
            || $host === 'forms.gle';

        if (! $isGoogleForms) {
            throw new InvalidArgumentException('URL harus berupa tautan Google Form (docs.google.com/forms/... atau forms.gle/...).');
        }

        if ($host === 'docs.google.com' && preg_match('#^(/forms/d/(?:e/)?[^/]+)/edit/?$#', $path, $m)) {
            $trimmed = 'https://docs.google.com'.$m[1].'/viewform';
        } elseif (($parts['scheme'] ?? '') === 'http') {
            $trimmed = preg_replace('/^http:/i', 'https:', $trimmed) ?? $trimmed;
        }

        return $trimmed;
    }

    /**
     * @return array<int|string, mixed>|null
     */
    private function extractPublicLoadData(string $html): ?array
    {
        if (! preg_match('/FB_PUBLIC_LOAD_DATA_\s*=\s*\[/', $html, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $startPos = $match[0][1] + strlen($match[0][0]) - 1;
        $length = strlen($html);
        $depth = 0;
        $inString = false;
        $escape = false;
        $endPos = null;

        for ($i = $startPos; $i < $length; $i++) {
            $char = $html[$i];

            if ($inString) {
                if ($escape) {
                    $escape = false;
                } elseif ($char === '\\') {
                    $escape = true;
                } elseif ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;
            } elseif ($char === '[') {
                $depth++;
            } elseif ($char === ']') {
                $depth--;
                if ($depth === 0) {
                    $endPos = $i;
                    break;
                }
            }
        }

        if ($endPos === null) {
            return null;
        }

        $json = substr($html, $startPos, $endPos - $startPos + 1);
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<int|string, mixed>  $payload
     */
    private function extractFormTitle(array $payload, string $html): ?string
    {
        $title = $payload[1][8] ?? $payload[3] ?? null;
        if (is_string($title) && trim($title) !== '') {
            return trim($title);
        }

        if (preg_match('/<title>(.*?)<\/title>/is', $html, $m)) {
            $rawTitle = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $cleaned = preg_replace('/\s*-\s*Google\s+(?:Forms|Formulir)\s*$/i', '', $rawTitle) ?? $rawTitle;
            if (trim($cleaned) !== '') {
                return trim($cleaned);
            }
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $rawChoices
     * @return array<int, string>
     */
    private function extractOptionsFromList(array $rawChoices): array
    {
        $options = [];
        foreach ($rawChoices as $choice) {
            if (! is_array($choice)) {
                continue;
            }
            $label = trim((string) ($choice[0] ?? ''));
            if ($label === '' || $label === '__other_option__') {
                continue;
            }
            $options[] = $label;
        }

        return $options;
    }
}
