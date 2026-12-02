@extends('layouts.app')

@section('title', 'Penilaian: ' . $assignment->title)

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb -->
    <div>
        <a href="{{ route('guru.rombel.show', ['rombel' => $assignment->rombel_id, 'tab' => 'tugas']) }}"
           class="text-xs text-indigo-600 font-semibold hover:underline flex items-center space-x-1 mb-2">
            <span>&larr;</span>
            <span>Kembali ke Tugas {{ $assignment->rombel->name }}</span>
        </a>
    </div>

    <!-- Assignment Info Card -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-gray-100 pb-4 mb-4">
            <div>
                <span class="px-2.5 py-0.5 rounded text-xs font-semibold bg-indigo-50 text-indigo-700">
                    {{ $assignment->rombel->name }}
                </span>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">{{ $assignment->title }}</h1>
            </div>
            <div class="text-xs text-gray-500 bg-gray-50 px-3 py-2 rounded-xl border border-gray-100">
                Deadline: <strong class="text-gray-800">{{ $assignment->deadline ? $assignment->deadline->translatedFormat('d F Y, H:i') : '-' }}</strong>
            </div>
        </div>

        @if ($assignment->description)
            <div class="text-sm text-gray-700 whitespace-pre-line mb-4">
                {{ $assignment->description }}
            </div>
        @endif

        @if ($assignment->attachment_path)
            <div class="mt-3">
                <a href="{{ asset('storage/' . $assignment->attachment_path) }}" target="_blank"
                   class="inline-flex items-center space-x-1.5 text-xs text-indigo-600 hover:text-indigo-800 font-semibold bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-lg transition">
                    <span aria-hidden="true">&#8250;</span>
                    <span>Unduh File Lampiran Tugas Guru</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Submissions List -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-gray-900">
                Pengumpulan Tugas Siswa ({{ $assignment->submissions->count() }})
            </h2>
            <span class="text-xs text-gray-500">
                Terkumpul: {{ $assignment->submissions->count() }} siswa
            </span>
        </div>

        @if ($assignment->submissions->isEmpty())
            <div class="text-center py-10 text-gray-400 text-sm">
                Belum ada siswa yang mengumpulkan tugas ini.
            </div>
        @else
            <div class="space-y-4">
                @foreach ($assignment->submissions as $s)
                    <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/50 hover:bg-gray-50 transition">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 mb-3">
                            <div class="flex items-center space-x-2">
                                <span class="font-bold text-gray-900 text-sm">{{ $s->student->name ?? 'Siswa' }}</span>
                                <span class="text-xs text-gray-400">({{ $s->student->email ?? '' }})</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $s->status === 'late' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $s->status === 'late' ? 'Terlambat' : 'Tepat Waktu' }}
                                </span>
                                <span class="text-[11px] text-gray-500">
                                    {{ $s->submitted_at ? $s->submitted_at->translatedFormat('d M Y, H:i') : '' }}
                                </span>
                            </div>
                        </div>

                        <!-- Submission link -->
                        @if ($s->file_path)
                            <div class="mb-3">
                                <a href="{{ filter_var($s->file_path, FILTER_VALIDATE_URL) ? $s->file_path : asset('storage/' . $s->file_path) }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center space-x-1.5 text-xs text-indigo-600 hover:text-indigo-800 font-semibold bg-white border border-gray-200 hover:border-indigo-300 px-3 py-1.5 rounded-lg shadow-2xs transition">
                                    <span aria-hidden="true">&#8250;</span>
                                    <span>Buka Link Jawaban Siswa</span>
                                </a>
                            </div>
                        @endif

                        <!-- Form Penilaian -->
                        <form method="POST" action="{{ route('guru.submission.nilai', $s->id) }}" class="mt-3 pt-3 border-t border-gray-200/80">
                            @csrf
                            @method('PUT')
                            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                                <div class="w-full sm:w-28">
                                    <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Nilai (0-100)</label>
                                    <input type="number" name="grade" min="0" max="100" required value="{{ old('grade', $s->grade) }}" placeholder="Contoh: 85"
                                           class="w-full px-3 py-1.5 rounded-lg border border-gray-300 text-sm font-bold text-gray-900 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <div class="flex-1 w-full">
                                    <label class="block text-[11px] font-semibold text-gray-600 mb-0.5">Catatan / Feedback Guru (Opsional)</label>
                                    <input type="text" name="feedback" value="{{ old('feedback', $s->feedback) }}" placeholder="Bagus sekali, analisisnya sangat tepat..."
                                           class="w-full px-3 py-1.5 rounded-lg border border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <div class="self-end sm:self-end pt-4 sm:pt-0">
                                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-xs px-4 py-2 rounded-lg transition shadow-sm whitespace-nowrap">
                                        Simpan Nilai
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
