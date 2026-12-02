<?php

namespace Tests\Feature;

use App\Models\HasilUjian;
use App\Models\Rombel;
use App\Models\SoalUjian;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class SoalImportTest extends TestCase
{
    use RefreshDatabase;

    private function createGuru(): User
    {
        return User::factory()->create(['role' => 'guru']);
    }

    private function createRombelForGuru(User $guru): Rombel
    {
        return Rombel::create([
            'name' => 'X TJKT 1',
            'mapel' => 'PIPAS',
            'teacher_id' => $guru->id,
            'join_code' => 'ABC123',
        ]);
    }

    private function buildPdfWithText(array $lines): string
    {
        $streamBody = "BT\n/F1 12 Tf\n50 750 Td\n";
        foreach ($lines as $index => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            if ($index > 0) {
                $streamBody .= "0 -16 Td\n";
            }
            $streamBody .= "({$escaped}) Tj\n";
        }
        $streamBody .= 'ET';

        $compressed = gzcompress($streamBody);
        $len = strlen($compressed);

        return "%PDF-1.4\n"
            ."1 0 obj\n<< /Length {$len} /Filter /FlateDecode >>\nstream\n{$compressed}\nendstream\nendobj\n"
            .'%%EOF';
    }

    public function test_guru_can_see_import_panel_on_ulangan_tab(): void
    {
        $guru = $this->createGuru();
        $rombel = $this->createRombelForGuru($guru);

        $response = $this->actingAs($guru)->get(route('guru.rombel.show', ['rombel' => $rombel->id, 'tab' => 'ulangan']));

        $response->assertOk();
        $response->assertSee('Import Soal Otomatis');
        $response->assertSee('Dari PDF');
        $response->assertSee('Dari Spreadsheet');
        $response->assertSee('Dari Google Form');
    }

    public function test_guru_can_create_ulangan_with_a_start_deadline(): void
    {
        $guru = $this->createGuru();
        $rombel = $this->createRombelForGuru($guru);
        $deadline = now()->addHour()->startOfMinute();

        $this->actingAs($guru)
            ->post(route('guru.ujian.store', $rombel->id), [
                'title' => 'Ulangan Materi Zat',
                'duration_minutes' => 45,
                'deadline' => $deadline->format('Y-m-d\TH:i'),
                'questions' => [
                    [
                        'question' => 'Apa yang dimaksud dengan zat?',
                        'type' => 'mc',
                        'options' => ['Materi', 'Energi'],
                        'correct_answer' => 'A',
                    ],
                ],
            ])
            ->assertRedirect(route('guru.rombel.show', ['rombel' => $rombel->id, 'tab' => 'ulangan']));

        $ujian = Ujian::where('title', 'Ulangan Materi Zat')->firstOrFail();

        $this->assertTrue($ujian->deadline->equalTo($deadline));
    }

    public function test_siswa_cannot_start_ulangan_after_its_deadline(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);
        $rombel = $this->createRombelForGuru($this->createGuru());
        $rombel->students()->attach($siswa->id);
        $ujian = Ujian::create([
            'rombel_id' => $rombel->id,
            'title' => 'Ulangan yang Sudah Ditutup',
            'duration_minutes' => 45,
            'deadline' => now()->subMinute(),
        ]);

        $this->actingAs($siswa)
            ->get(route('siswa.rombel.show', ['rombel' => $rombel->id, 'tab' => 'ulangan']))
            ->assertOk()
            ->assertSee('Waktu Mulai Berakhir')
            ->assertDontSee('Mulai Ulangan');

        $this->get(route('siswa.ujian.kerjakan', $ujian->id))
            ->assertRedirect(route('siswa.rombel.show', ['rombel' => $rombel->id, 'tab' => 'ulangan']))
            ->assertSessionHas('error');
    }

    public function test_guru_can_monitor_ulangan_completion_counts(): void
    {
        $guru = $this->createGuru();
        $rombel = $this->createRombelForGuru($guru);
        $siswaSelesai = User::factory()->create(['role' => 'siswa']);
        $siswaBelum = User::factory()->create(['role' => 'siswa']);
        $rombel->students()->attach([$siswaSelesai->id, $siswaBelum->id]);
        $ujian = Ujian::create([
            'rombel_id' => $rombel->id,
            'title' => 'Ulangan Pemantauan',
            'duration_minutes' => 45,
        ]);
        HasilUjian::create([
            'ujian_id' => $ujian->id,
            'student_id' => $siswaSelesai->id,
            'answers' => [],
            'submitted_at' => now(),
        ]);

        $this->actingAs($guru)
            ->get(route('guru.ujian.show', $ujian->id))
            ->assertOk()
            ->assertSee('Total Peserta')
            ->assertSee('Sudah Mengerjakan')
            ->assertSee('Belum Mengerjakan')
            ->assertSee('Progres Pengerjaan');
    }

    public function test_siswa_cannot_access_import_preview_or_template(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($siswa)
            ->postJson(route('guru.soal.import-preview'), ['source' => 'gform', 'gform_url' => 'https://docs.google.com/forms/d/e/test/viewform'])
            ->assertForbidden();

        $this->actingAs($siswa)
            ->get(route('guru.soal.template'))
            ->assertForbidden();
    }

    public function test_guru_can_import_questions_from_csv_spreadsheet(): void
    {
        $guru = $this->createGuru();

        $csvContent = implode("\n", [
            'Pertanyaan;Tipe;Opsi A;Opsi B;Opsi C;Opsi D;Kunci Jawaban',
            '"Perubahan cair menjadi gas disebut...";mc;Menguap;Membeku;Mencair;Menyublim;A',
            '"Jelaskan proses fotosintesis secara singkat!";essay;;;;;',
        ]);

        $file = UploadedFile::fake()->createWithContent('soal.csv', $csvContent);

        $response = $this->actingAs($guru)->postJson(route('guru.soal.import-preview'), [
            'source' => 'spreadsheet',
            'file' => $file,
        ]);

        $response->assertOk();
        $response->assertJsonCount(2, 'questions');
        $response->assertJsonPath('questions.0.type', 'mc');
        $response->assertJsonPath('questions.0.question', 'Perubahan cair menjadi gas disebut...');
        $response->assertJsonPath('questions.0.options', ['Menguap', 'Membeku', 'Mencair', 'Menyublim']);
        $response->assertJsonPath('questions.0.correct_answer', 'Menguap');
        $response->assertJsonPath('questions.1.type', 'essay');
        $response->assertJsonPath('questions.1.correct_answer', null);
    }

    public function test_guru_can_download_xlsx_template_and_reimport_it(): void
    {
        $guru = $this->createGuru();

        $download = $this->actingAs($guru)->get(route('guru.soal.template'));
        $download->assertOk();
        $download->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $xlsxBinary = $download->getContent();

        $tempPath = tempnam(sys_get_temp_dir(), 'tpl_check_');
        file_put_contents($tempPath, $xlsxBinary);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tempPath) === true);
        $this->assertNotFalse($zip->locateName('xl/styles.xml'));
        $this->assertNotFalse($zip->locateName('xl/sharedStrings.xml'));
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet2.xml'));
        $zip->close();
        @unlink($tempPath);

        $file = UploadedFile::fake()->createWithContent('template-import-soal.xlsx', $xlsxBinary);

        $import = $this->actingAs($guru)->postJson(route('guru.soal.import-preview'), [
            'source' => 'spreadsheet',
            'file' => $file,
        ]);

        $import->assertOk();
        $import->assertJsonCount(3, 'questions');
        $import->assertJsonPath('questions.0.type', 'mc');
        $import->assertJsonPath('questions.0.options', ['Mencair', 'Menyublim', 'Mengembun', 'Membeku', 'Mengkristal']);
        $import->assertJsonPath('questions.0.correct_answer', 'Menyublim');
        $import->assertJsonPath('questions.1.type', 'mc');
        $import->assertJsonPath('questions.1.options', ['H2O', 'CO2', 'O2', 'NaCl']);
        $import->assertJsonPath('questions.1.correct_answer', 'H2O');
        $import->assertJsonPath('questions.2.type', 'essay');
    }

    public function test_guru_can_import_questions_from_ods_spreadsheet(): void
    {
        $guru = $this->createGuru();

        $tempPath = tempnam(sys_get_temp_dir(), 'ods_test_');
        $zip = new ZipArchive;
        $zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $contentXml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<office:document-content xmlns:office="urn:oasis:names:tc:opendocument:xmlns:office:1.0" '
            .'xmlns:table="urn:oasis:names:tc:opendocument:xmlns:table:1.0" '
            .'xmlns:text="urn:oasis:names:tc:opendocument:xmlns:text:1.0">'
            .'<office:body><office:spreadsheet><table:table table:name="Sheet1">'
            .'<table:table-row>'
            .'<table:table-cell><text:p>Pertanyaan</text:p></table:table-cell>'
            .'<table:table-cell><text:p>Opsi A</text:p></table:table-cell>'
            .'<table:table-cell><text:p>Opsi B</text:p></table:table-cell>'
            .'<table:table-cell><text:p>Opsi C</text:p></table:table-cell>'
            .'<table:table-cell><text:p>Kunci</text:p></table:table-cell>'
            .'</table:table-row>'
            .'<table:table-row>'
            .'<table:table-cell><text:p>Satuan suhu SI adalah...</text:p></table:table-cell>'
            .'<table:table-cell><text:p>Celsius</text:p></table:table-cell>'
            .'<table:table-cell><text:p>Kelvin</text:p></table:table-cell>'
            .'<table:table-cell><text:p>Fahrenheit</text:p></table:table-cell>'
            .'<table:table-cell><text:p>B</text:p></table:table-cell>'
            .'</table:table-row>'
            .'</table:table></office:spreadsheet></office:body></office:document-content>';
        $zip->addFromString('content.xml', $contentXml);
        $zip->close();

        $odsBinary = file_get_contents($tempPath);
        @unlink($tempPath);

        $file = UploadedFile::fake()->createWithContent('soal.ods', $odsBinary);

        $response = $this->actingAs($guru)->postJson(route('guru.soal.import-preview'), [
            'source' => 'spreadsheet',
            'file' => $file,
        ]);

        $response->assertOk();
        $response->assertJsonCount(1, 'questions');
        $response->assertJsonPath('questions.0.correct_answer', 'Kelvin');
    }

    public function test_guru_can_import_questions_from_pdf(): void
    {
        $guru = $this->createGuru();

        $pdfBinary = $this->buildPdfWithText([
            '1. Alat untuk mengukur suhu adalah...',
            'A. Barometer',
            'B. Termometer',
            'C. Higrometer',
            'D. Anemometer',
            'Kunci: B',
            '2. Jelaskan pengertian energi terbarukan!',
        ]);

        $file = UploadedFile::fake()->createWithContent('ujian.pdf', $pdfBinary);

        $response = $this->actingAs($guru)->postJson(route('guru.soal.import-preview'), [
            'source' => 'pdf',
            'file' => $file,
        ]);

        $response->assertOk();
        $response->assertJsonCount(2, 'questions');
        $response->assertJsonPath('questions.0.type', 'mc');
        $response->assertJsonPath('questions.0.question', 'Alat untuk mengukur suhu adalah...');
        $response->assertJsonPath('questions.0.options', ['Barometer', 'Termometer', 'Higrometer', 'Anemometer']);
        $response->assertJsonPath('questions.0.correct_answer', 'Termometer');
        $response->assertJsonPath('questions.1.type', 'essay');
        $response->assertJsonPath('questions.1.question', 'Jelaskan pengertian energi terbarukan!');
    }

    public function test_pdf_without_readable_text_returns_validation_error(): void
    {
        $guru = $this->createGuru();
        $emptyPdf = "%PDF-1.4\n1 0 obj\n<< /Length 0 >>\nstream\n\nendstream\nendobj\n%%EOF";
        $file = UploadedFile::fake()->createWithContent('scan.pdf', $emptyPdf);

        $response = $this->actingAs($guru)->postJson(route('guru.soal.import-preview'), [
            'source' => 'pdf',
            'file' => $file,
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message']);
    }

    public function test_guru_can_import_questions_from_google_form_url(): void
    {
        $guru = $this->createGuru();

        $fbPublicLoadData = [
            null,
            [
                null,
                [
                    [1001, 'Bagian 1', null, 8],
                    [1002, 'Simbol kimia untuk air adalah...', null, 2, [[10, [['H2O'], ['CO2'], ['O2'], ['NaCl']]]]],
                    [1003, 'Jelaskan perbedaan unsur dan senyawa!', 'Sertakan contoh.', 1, [[11]]],
                ],
                null,
                null,
                null,
                null,
                null,
                null,
                'Kuis PIPAS Materi Zat',
            ],
        ];

        $html = '<html><head><title>Kuis PIPAS Materi Zat - Google Forms</title></head><body>'
            .'<script>var FB_PUBLIC_LOAD_DATA_ = '.json_encode($fbPublicLoadData).';</script>'
            .'</body></html>';

        Http::fake([
            'docs.google.com/*' => Http::response($html, 200),
        ]);

        $response = $this->actingAs($guru)->postJson(route('guru.soal.import-preview'), [
            'source' => 'gform',
            'gform_url' => 'https://docs.google.com/forms/d/e/1FAIpQLSdTestForm/viewform',
        ]);

        $response->assertOk();
        $response->assertJsonPath('title', 'Kuis PIPAS Materi Zat');
        $response->assertJsonCount(2, 'questions');
        $response->assertJsonPath('questions.0.type', 'mc');
        $response->assertJsonPath('questions.0.options', ['H2O', 'CO2', 'O2', 'NaCl']);
        $response->assertJsonPath('questions.1.type', 'essay');
        $response->assertJsonPath('questions.1.question', "Jelaskan perbedaan unsur dan senyawa!\nSertakan contoh.");
        $this->assertNotEmpty($response->json('warnings'));
    }

    public function test_google_form_rejects_non_google_urls_and_private_forms(): void
    {
        $guru = $this->createGuru();

        $this->actingAs($guru)->postJson(route('guru.soal.import-preview'), [
            'source' => 'gform',
            'gform_url' => 'https://example.com/fake-form',
        ])->assertStatus(422);

        Http::fake([
            'docs.google.com/*' => Http::response('<html><form action="https://accounts.google.com/ServiceLogin"></form></html>', 200),
        ]);

        $this->actingAs($guru)->postJson(route('guru.soal.import-preview'), [
            'source' => 'gform',
            'gform_url' => 'https://docs.google.com/forms/d/e/1FAIpQLPrivate/viewform',
        ])->assertStatus(422);
    }

    public function test_guru_can_manage_add_and_delete_soal_on_existing_ujian(): void
    {
        $guru = $this->createGuru();
        $otherGuru = $this->createGuru();
        $rombel = $this->createRombelForGuru($guru);

        $ujian = Ujian::create([
            'rombel_id' => $rombel->id,
            'title' => 'Asesmen Sumatif 1',
            'duration_minutes' => 45,
        ]);

        $this->actingAs($otherGuru)
            ->get(route('guru.ujian.show', $ujian->id))
            ->assertForbidden();

        $this->actingAs($guru)
            ->get(route('guru.ujian.show', $ujian->id))
            ->assertOk()
            ->assertSee('Asesmen Sumatif 1')
            ->assertSee('Import Soal Otomatis');

        $this->actingAs($guru)
            ->post(route('guru.ujian.soal.store', $ujian->id), [
                'questions' => [
                    [
                        'question' => 'Zat tunggal yang tidak dapat diuraikan lagi adalah...',
                        'type' => 'mc',
                        'options' => ['Unsur', 'Senyawa', 'Campuran', 'Larutan'],
                        'correct_answer' => 'A',
                    ],
                ],
            ])
            ->assertRedirect(route('guru.ujian.show', $ujian->id));

        $soal = SoalUjian::where('ujian_id', $ujian->id)->firstOrFail();
        $this->assertSame('Unsur', $soal->correct_answer);

        $this->actingAs($otherGuru)
            ->delete(route('guru.soal.destroy', $soal->id))
            ->assertForbidden();

        $this->actingAs($guru)
            ->delete(route('guru.soal.destroy', $soal->id))
            ->assertRedirect(route('guru.ujian.show', $ujian->id));

        $this->assertDatabaseMissing('soal_ujian', ['id' => $soal->id]);
    }
}
