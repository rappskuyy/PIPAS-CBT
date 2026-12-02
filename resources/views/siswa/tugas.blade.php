@extends('layouts.app')

@section('title', $assignment->title)

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Breadcrumb -->
    <div>
        <a href="{{ route('siswa.rombel.show', ['rombel' => $rombel->id, 'tab' => 'tugas']) }}"
           class="text-xs text-emerald-600 font-semibold hover:underline flex items-center space-x-1 mb-2">
            <span>&larr;</span>
            <span>Kembali ke Tugas {{ $rombel->name }}</span>
        </a>
    </div>

    <!-- Assignment Info -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-gray-100 pb-4 mb-4">
            <div>
                <span class="px-2.5 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700">
                    {{ $rombel->name }}
                </span>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">{{ $assignment->title }}</h1>
            </div>
            @php
                $isLateDeadline = now()->gt($assignment->deadline);
            @endphp
            <div class="text-xs {{ $isLateDeadline ? 'bg-rose-50 text-rose-700 border-rose-100' : 'bg-gray-50 text-gray-600 border-gray-200' }} px-3.5 py-2 rounded-xl border">
                <span>Batas Waktu: </span>
                <strong class="font-bold">{{ $assignment->deadline ? $assignment->deadline->translatedFormat('d F Y, H:i') : '-' }}</strong>
                @if ($isLateDeadline)
                    <span class="block text-[10px] text-rose-500 font-semibold">(Telah melewati batas waktu)</span>
                @endif
            </div>
        </div>

        @if ($assignment->description)
            <div class="text-sm text-gray-700 whitespace-pre-line mb-4">
                {{ $assignment->description }}
            </div>
        @endif

        @if ($assignment->attachment_path)
            <div class="mt-4 pt-4 border-t border-gray-100">
                <a href="{{ asset('storage/' . $assignment->attachment_path) }}" target="_blank"
                   class="inline-flex items-center space-x-1.5 text-xs text-emerald-700 hover:text-emerald-900 font-semibold bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-lg transition">
                    <span aria-hidden="true">&#8250;</span>
                    <span>Unduh Lembar Kerja Guru</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Status Pengumpulan & Upload Box -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <h2 class="text-base font-bold text-gray-900 mb-4">Pengumpulan Tugas Anda</h2>

        @if ($submission)
            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/60 mb-6 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500">Status Pengiriman:</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $submission->status === 'late' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                        {{ $submission->status === 'late' ? 'Terkirim Terlambat' : 'Terkirim Tepat Waktu' }}
                    </span>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500">Waktu Dikumpulkan:</span>
                    <span class="text-xs font-medium text-gray-800">
                        {{ $submission->submitted_at ? $submission->submitted_at->translatedFormat('d F Y, H:i') : '-' }}
                    </span>
                </div>

                <div class="flex items-center justify-between">
                    <span class="text-xs text-gray-500">Link Jawaban Anda:</span>
                    <a href="{{ filter_var($submission->file_path, FILTER_VALIDATE_URL) ? $submission->file_path : asset('storage/' . $submission->file_path) }}" target="_blank" rel="noopener noreferrer"
                       class="text-xs text-emerald-600 hover:text-emerald-800 font-semibold underline">
                        Buka Jawaban Anda &rarr;
                    </a>
                </div>

                @if ($submission->grade !== null)
                    <div class="pt-3 border-t border-gray-200 flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-700">Nilai dari Guru:</span>
                        <span class="px-3 py-1 rounded-lg text-base font-extrabold bg-indigo-100 text-indigo-700">
                            {{ $submission->grade }} / 100
                        </span>
                    </div>
                    @if ($submission->feedback)
                        <div class="bg-indigo-50/70 p-3 rounded-lg border border-indigo-100 text-xs text-indigo-900">
                            <strong>Catatan Guru:</strong>
                            <p class="mt-0.5">{{ $submission->feedback }}</p>
                        </div>
                    @endif
                @else
                    <div class="pt-2 text-xs text-gray-400 italic">
                        Menunggu guru memeriksa dan memberikan penilaian.
                    </div>
                @endif
            </div>
        @endif

        @if ($submission && $submission->grade !== null)
            <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 text-center text-xs text-gray-500">
                Tugas ini telah dinilai oleh guru dan tidak dapat dikumpulkan ulang.
            </div>
        @else
            <form method="POST" action="{{ route('siswa.tugas.kumpul', $assignment->id) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">
                        {{ $submission ? 'Perbarui Link Jawaban' : 'Link Jawaban Tugas' }}
                    </label>
                    <input type="url" name="link" required value="{{ old('link', $submission && filter_var($submission->file_path, FILTER_VALIDATE_URL) ? $submission->file_path : '') }}"
                           placeholder="https://drive.google.com/..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <p class="text-[11px] text-gray-400 mt-1">Tempel tautan Google Drive atau layanan penyimpanan lain. Pastikan akses tautan sudah dibagikan kepada guru.</p>
                </div>

                <button type="submit"
                        class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-sm px-6 py-2.5 rounded-xl transition shadow-sm">
                    {{ $submission ? 'Perbarui Jawaban Tugas' : 'Kirim Tugas Sekarang' }}
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
