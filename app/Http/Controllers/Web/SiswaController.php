<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\HasilUjian;
use App\Models\Rombel;
use App\Models\Submission;
use App\Models\Ujian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SiswaController extends Controller
{
    public function dashboard()
    {
        $user = Auth::user();

        $rombels = $user->rombelDiikuti()
            ->with('teacher:id,name')
            ->withCount(['materials', 'assignments', 'ujian'])
            ->orderBy('id', 'desc')
            ->get();

        return view('siswa.dashboard', compact('rombels'));
    }

    public function gabungRombel(Request $request)
    {
        $data = $request->validate([
            'kode' => 'required|string',
        ]);

        $kode = strtoupper(trim($data['kode']));
        $rombel = Rombel::where('join_code', $kode)->first();

        if (! $rombel) {
            return back()->with('error', 'Kode kelas/rombel tidak ditemukan. Pastikan kode yang Anda masukkan benar.');
        }

        $user = Auth::user();

        if ($user->rombelDiikuti()->where('rombels.id', $rombel->id)->exists()) {
            return redirect()->route('siswa.rombel.show', $rombel->id)
                ->with('info', "Anda sudah terdaftar di kelas '{$rombel->name}'.");
        }

        $user->rombelDiikuti()->syncWithoutDetaching([$rombel->id]);

        return redirect()->route('siswa.rombel.show', $rombel->id)
            ->with('success', "Berhasil bergabung ke kelas '{$rombel->name}'!");
    }

    public function showRombel(Rombel $rombel, Request $request)
    {
        $user = Auth::user();
        abort_unless($rombel->bisaDiakses($user), 403, 'Anda belum bergabung di kelas ini.');

        $materials = $rombel->materials()->latest()->get();

        $assignments = $rombel->assignments()
            ->with(['submissions' => fn ($q) => $q->where('student_id', $user->id)])
            ->latest()
            ->get();

        $ujian = $rombel->ujian()
            ->with(['hasil' => fn ($q) => $q->where('student_id', $user->id)])
            ->withCount('soal')
            ->latest()
            ->get();

        $activeTab = $request->query('tab', 'materi');

        return view('siswa.rombel', compact('rombel', 'materials', 'assignments', 'ujian', 'activeTab'));
    }

    public function showTugas(Assignment $assignment)
    {
        $user = Auth::user();
        $rombel = $assignment->rombel;
        abort_unless($rombel->bisaDiakses($user), 403, 'Akses ditolak.');

        $submission = Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        return view('siswa.tugas', compact('assignment', 'rombel', 'submission'));
    }

    public function kumpulTugas(Assignment $assignment, Request $request)
    {
        $user = Auth::user();
        $rombel = $assignment->rombel;
        abort_unless($rombel->bisaDiakses($user), 403, 'Akses ditolak.');

        $lama = Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        if ($lama && $lama->grade !== null) {
            return back()->with('error', 'Tugas ini sudah dinilai oleh guru dan tidak dapat dikumpulkan ulang.');
        }

        $request->validate([
            'file' => 'required|file|max:51200|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,webp,zip,rar,txt',
        ]);

        $filePath = $request->file('file')->store('pengumpulan', 'public');

        if ($lama && $lama->file_path) {
            Storage::disk('public')->delete($lama->file_path);
        }

        $now = now();
        $status = $now->gt($assignment->deadline) ? 'late' : 'ontime';

        Submission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $user->id],
            [
                'file_path' => $filePath,
                'submitted_at' => $now,
                'status' => $status,
            ]
        );

        $statusText = $status === 'late' ? ' (Terlambat)' : ' (Tepat Waktu)';
        return back()->with('success', 'Jawaban tugas Anda berhasil diunggah' . $statusText . '!');
    }

    public function kerjakanUjian(Ujian $ujian)
    {
        $user = Auth::user();
        $rombel = $ujian->rombel;
        abort_unless($rombel->bisaDiakses($user), 403, 'Akses ditolak.');

        $sudah = HasilUjian::where('ujian_id', $ujian->id)
            ->where('student_id', $user->id)
            ->first();

        if ($sudah) {
            return redirect()->route('siswa.rombel.show', ['rombel' => $rombel->id, 'tab' => 'cbt'])
                ->with('info', "Anda sudah mengerjakan ujian ini dengan nilai: {$sudah->score}.");
        }

        $soal = $ujian->soal()->get(['id', 'question', 'type', 'options']);

        return view('siswa.cbt', compact('ujian', 'rombel', 'soal'));
    }

    public function kumpulUjian(Ujian $ujian, Request $request)
    {
        $user = Auth::user();
        $rombel = $ujian->rombel;
        abort_unless($rombel->bisaDiakses($user), 403, 'Akses ditolak.');

        $sudah = HasilUjian::where('ujian_id', $ujian->id)
            ->where('student_id', $user->id)
            ->first();

        if ($sudah) {
            return redirect()->route('siswa.rombel.show', ['rombel' => $rombel->id, 'tab' => 'cbt'])
                ->with('info', 'Jawaban ujian Anda sudah terekam sebelumnya.');
        }

        $answers = $request->input('answers', []);
        $violations = (int) $request->input('violations_count', 0);

        // Auto scoring untuk pilihan ganda (mc)
        $pgList = $ujian->soal()->where('type', 'mc')->get();
        $benar = 0;
        foreach ($pgList as $item) {
            $userAns = trim((string) ($answers[$item->id] ?? ''));
            if ($userAns !== '' && $userAns === trim((string) $item->correct_answer)) {
                $benar++;
            }
        }

        $skor = $pgList->count() > 0 ? (int) round(($benar / $pgList->count()) * 100) : null;

        HasilUjian::create([
            'ujian_id' => $ujian->id,
            'student_id' => $user->id,
            'answers' => $answers,
            'score' => $skor,
            'violations_count' => $violations,
            'submitted_at' => now(),
        ]);

        $scoreMsg = $skor !== null ? " Nilai otomatis: {$skor} ({$benar} dari {$pgList->count()} benar)." : "";

        return redirect()->route('siswa.rombel.show', ['rombel' => $rombel->id, 'tab' => 'cbt'])
            ->with('success', "Ujian '{$ujian->title}' berhasil diselesaikan dan dikumpulkan!" . $scoreMsg);
    }
}
