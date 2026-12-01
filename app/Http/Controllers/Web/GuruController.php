<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\HasilUjian;
use App\Models\Material;
use App\Models\Rombel;
use App\Models\Submission;
use App\Models\Ujian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GuruController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = Auth::user();

        $rombels = $user->rombelDiajar()
            ->withCount(['students', 'materials', 'assignments', 'ujian'])
            ->orderBy('id', 'desc')
            ->get();

        $rombelIds = $rombels->pluck('id');

        // Antrean tugas guru (yang perlu dinilai)
        $antreanTugas = Assignment::whereIn('rombel_id', $rombelIds)
            ->with(['rombel' => fn ($q) => $q->withCount('students')])
            ->withCount([
                'submissions',
                'submissions as belum_dinilai' => fn ($q) => $q->whereNull('grade'),
            ])
            ->latest()
            ->limit(8)
            ->get();

        // Aktivitas pengerjaan ujian terbaru siswa
        $ujianIds = Ujian::whereIn('rombel_id', $rombelIds)->pluck('id');
        $aktivitasUjian = HasilUjian::whereIn('ujian_id', $ujianIds)
            ->with([
                'student:id,name,email',
                'ujian:id,title,rombel_id',
                'ujian.rombel:id,name',
            ])
            ->latest('submitted_at')
            ->limit(10)
            ->get();

        return view('guru.dashboard', compact('rombels', 'antreanTugas', 'aktivitasUjian'));
    }

    public function storeRombel(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        do {
            $kode = strtoupper(Str::random(6));
        } while (Rombel::where('join_code', $kode)->exists());

        $rombel = Rombel::create([
            'name' => $data['name'],
            'mapel' => 'PIPAS',
            'teacher_id' => Auth::id(),
            'join_code' => $kode,
        ]);

        return redirect()->route('guru.rombel.show', $rombel->id)
            ->with('success', "Rombel '{$rombel->name}' berhasil dibuat dengan kode join: {$kode}");
    }

    public function showRombel(Rombel $rombel, Request $request)
    {
        abort_unless($rombel->teacher_id === Auth::id(), 403, 'Akses ditolak.');

        $materials = $rombel->materials()->latest()->get();

        $assignments = $rombel->assignments()
            ->withCount([
                'submissions',
                'submissions as belum_dinilai' => fn ($q) => $q->whereNull('grade'),
            ])
            ->latest()
            ->get();

        $ujian = $rombel->ujian()
            ->withCount(['soal', 'hasil'])
            ->latest()
            ->get();

        // Data rekap nilai untuk tab Rekap Nilai
        $tugasList = $rombel->assignments()->get(['id', 'title']);
        $ujianList = $rombel->ujian()->get(['id', 'title']);

        $students = $rombel->students()->orderBy('name')->with([
            'submissions' => fn ($q) => $q->whereIn('assignment_id', $tugasList->pluck('id')),
            'hasilUjian'  => fn ($q) => $q->whereIn('ujian_id', $ujianList->pluck('id')),
        ])->get();

        $activeTab = $request->query('tab', 'materi');

        return view('guru.rombel', compact('rombel', 'materials', 'assignments', 'ujian', 'tugasList', 'ujianList', 'students', 'activeTab'));
    }

    public function storeMateri(Rombel $rombel, Request $request)
    {
        abort_unless($rombel->teacher_id === Auth::id(), 403);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:pdf,link,text',
            'file' => 'required_if:type,pdf|nullable|file|max:51200|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,webp,zip,rar,txt,mp4',
            'link' => 'required_if:type,link|nullable|url',
        ]);

        $filePath = null;
        if ($data['type'] === 'pdf' && $request->hasFile('file')) {
            $filePath = $request->file('file')->store('materi', 'public');
        } elseif ($data['type'] === 'link') {
            $filePath = $data['link'];
        }

        $rombel->materials()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'],
            'file_path' => $filePath,
        ]);

        return redirect()->route('guru.rombel.show', ['rombel' => $rombel->id, 'tab' => 'materi'])
            ->with('success', 'Materi berhasil ditambahkan.');
    }

    public function destroyMateri(Material $material)
    {
        abort_unless($material->rombel->teacher_id === Auth::id(), 403);

        if ($material->file_path && $material->type === 'pdf') {
            Storage::disk('public')->delete($material->file_path);
        }

        $rombelId = $material->rombel_id;
        $material->delete();

        return redirect()->route('guru.rombel.show', ['rombel' => $rombelId, 'tab' => 'materi'])
            ->with('success', 'Materi berhasil dihapus.');
    }

    public function storeTugas(Rombel $rombel, Request $request)
    {
        abort_unless($rombel->teacher_id === Auth::id(), 403);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'deadline' => 'required|date',
            'file' => 'nullable|file|max:51200|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,webp,zip,rar,txt',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('file')) {
            $attachmentPath = $request->file('file')->store('tugas', 'public');
        }

        $rombel->assignments()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'deadline' => $data['deadline'],
            'attachment_path' => $attachmentPath,
        ]);

        return redirect()->route('guru.rombel.show', ['rombel' => $rombel->id, 'tab' => 'tugas'])
            ->with('success', 'Tugas baru berhasil dibuat.');
    }

    public function showTugas(Assignment $assignment)
    {
        abort_unless($assignment->rombel->teacher_id === Auth::id(), 403);

        $assignment->load(['rombel', 'submissions.student']);

        return view('guru.tugas', compact('assignment'));
    }

    public function nilaiSubmission(Submission $submission, Request $request)
    {
        abort_unless($submission->assignment->rombel->teacher_id === Auth::id(), 403);

        $data = $request->validate([
            'grade' => 'required|integer|min:0|max:100',
            'feedback' => 'nullable|string|max:500',
        ]);

        $submission->update($data);

        return back()->with('success', 'Nilai dan feedback untuk siswa berhasil disimpan.');
    }

    public function storeUjian(Rombel $rombel, Request $request)
    {
        abort_unless($rombel->teacher_id === Auth::id(), 403);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'duration_minutes' => 'required|integer|min:1|max:300',
            'questions' => 'required|array|min:1',
            'questions.*.question' => 'required|string',
            'questions.*.type' => 'required|in:mc,essay',
            'questions.*.options' => 'nullable|array',
            'questions.*.correct_answer' => 'nullable|string',
        ]);

        DB::transaction(function () use ($data, $rombel) {
            $ujian = $rombel->ujian()->create([
                'title' => $data['title'],
                'duration_minutes' => $data['duration_minutes'],
            ]);

            foreach ($data['questions'] as $q) {
                // filter empty options if mc
                $options = null;
                if ($q['type'] === 'mc' && !empty($q['options'])) {
                    $options = array_values(array_filter($q['options'], fn ($o) => trim($o) !== ''));
                }

                $ujian->soal()->create([
                    'question' => $q['question'],
                    'type' => $q['type'],
                    'options' => $options,
                    'correct_answer' => $q['type'] === 'mc' ? ($q['correct_answer'] ?? null) : null,
                ]);
            }
        });

        return redirect()->route('guru.rombel.show', ['rombel' => $rombel->id, 'tab' => 'cbt'])
            ->with('success', 'Ujian CBT baru berhasil dibuat.');
    }

    public function exportNilai(Rombel $rombel)
    {
        abort_unless($rombel->teacher_id === Auth::id(), 403);

        $tugas = $rombel->assignments()->get(['id', 'title']);
        $ujian = $rombel->ujian()->get(['id', 'title']);

        $siswa = $rombel->students()->orderBy('name')->with([
            'submissions' => fn ($q) => $q->whereIn('assignment_id', $tugas->pluck('id')),
            'hasilUjian'  => fn ($q) => $q->whereIn('ujian_id', $ujian->pluck('id')),
        ])->get();

        $filename = 'rekap-nilai-' . Str::slug($rombel->name) . '-' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($tugas, $ujian, $siswa) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            $columns = ['No', 'Nama Siswa', 'Email'];
            foreach ($tugas as $t) {
                $columns[] = 'Tugas: ' . $t->title;
            }
            foreach ($ujian as $u) {
                $columns[] = 'Ujian: ' . $u->title;
            }
            fputcsv($file, $columns);

            $no = 1;
            foreach ($siswa as $s) {
                $subMap = $s->submissions->pluck('grade', 'assignment_id')->all();
                $examMap = $s->hasilUjian->pluck('score', 'ujian_id')->all();

                $row = [$no++, $s->name, $s->email];
                foreach ($tugas as $t) {
                    $row[] = isset($subMap[$t->id]) && $subMap[$t->id] !== null ? $subMap[$t->id] : '-';
                }
                foreach ($ujian as $u) {
                    $row[] = isset($examMap[$u->id]) && $examMap[$u->id] !== null ? $examMap[$u->id] : '-';
                }
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
