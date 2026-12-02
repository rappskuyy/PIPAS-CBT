<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Rombel;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentSubmissionAndIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_can_submit_a_link_instead_of_uploading_a_file(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $rombel = Rombel::create([
            'name' => 'X PIPAS 1',
            'mapel' => 'PIPAS',
            'teacher_id' => $guru->id,
            'join_code' => 'LINK01',
        ]);
        $rombel->students()->attach($siswa->id);
        $assignment = Assignment::create([
            'rombel_id' => $rombel->id,
            'title' => 'Laporan Pengamatan',
            'deadline' => now()->addDay(),
        ]);
        $link = 'https://drive.google.com/file/d/example/view';

        $this->actingAs($siswa)
            ->post(route('siswa.tugas.kumpul', $assignment->id), ['link' => $link])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $siswa->id,
            'file_path' => $link,
        ]);
    }

    public function test_teacher_dashboard_reports_exam_violations_and_auto_submission(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa']);
        $rombel = Rombel::create([
            'name' => 'X PIPAS 2',
            'mapel' => 'PIPAS',
            'teacher_id' => $guru->id,
            'join_code' => 'ULANG2',
        ]);
        $rombel->students()->attach($siswa->id);
        $ujian = Ujian::create([
            'rombel_id' => $rombel->id,
            'title' => 'Ulangan Integritas',
            'duration_minutes' => 30,
        ]);
        $this->actingAs($siswa)
            ->post(route('siswa.ujian.kumpul', $ujian->id), ['violations_count' => 4])
            ->assertRedirect(route('siswa.rombel.show', ['rombel' => $rombel->id, 'tab' => 'ulangan']));

        $this->assertDatabaseHas('hasil_ujian', [
            'ujian_id' => $ujian->id,
            'student_id' => $siswa->id,
            'violations_count' => 4,
            'notes' => 'Dikumpulkan otomatis setelah melewati batas 3 pelanggaran.',
        ]);

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('4 pelanggaran terdeteksi')
            ->assertSee('jawaban dikumpulkan otomatis');
    }
}
