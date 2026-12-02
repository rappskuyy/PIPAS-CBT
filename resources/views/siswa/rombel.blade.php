@extends('layouts.app')

@section('title', $rombel->name)

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Header -->
    <div>
        <a href="{{ route('siswa.dashboard') }}" class="text-xs text-emerald-600 font-semibold hover:underline flex items-center space-x-1 mb-2">
            <span>&larr;</span>
            <span>Kembali ke Dashboard Siswa</span>
        </a>
        <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                        {{ $rombel->mapel ?? 'PIPAS' }}
                    </span>
                    <span class="text-xs text-gray-500">Guru Pengajar: <strong>{{ $rombel->teacher->name ?? '-' }}</strong></span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">{{ $rombel->name }}</h1>
            </div>
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="border-b border-gray-200 flex space-x-6 overflow-x-auto text-sm font-medium">
        <a href="{{ route('siswa.rombel.show', ['rombel' => $rombel->id, 'tab' => 'materi']) }}"
           class="py-3 px-1 border-b-2 transition whitespace-nowrap {{ $activeTab === 'materi' ? 'border-emerald-600 text-emerald-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            Materi Pembelajaran ({{ $materials->count() }})
        </a>
        <a href="{{ route('siswa.rombel.show', ['rombel' => $rombel->id, 'tab' => 'tugas']) }}"
           class="py-3 px-1 border-b-2 transition whitespace-nowrap {{ $activeTab === 'tugas' ? 'border-emerald-600 text-emerald-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            Tugas & Pengumpulan ({{ $assignments->count() }})
        </a>
        <a href="{{ route('siswa.rombel.show', ['rombel' => $rombel->id, 'tab' => 'ulangan']) }}"
           class="py-3 px-1 border-b-2 transition whitespace-nowrap {{ $activeTab === 'ulangan' ? 'border-emerald-600 text-emerald-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            Ulangan ({{ $ujian->count() }})
        </a>
    </div>

    <!-- TAB 1: MATERI -->
    @if ($activeTab === 'materi')
        <div class="space-y-4">
            <h2 class="text-base font-bold text-gray-900">Materi Pelajaran PIPAS</h2>
            @if ($materials->isEmpty())
                <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-8 text-center text-gray-400 text-sm">
                    Guru belum mengunggah materi di kelas ini.
                </div>
            @else
                <div class="grid grid-cols-1 gap-3">
                    @foreach ($materials as $m)
                        <div class="bg-white rounded-2xl border border-gray-200 p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 hover:border-emerald-300 transition">
                            <div class="min-w-0">
                                <div class="flex items-center space-x-2">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase {{ $m->type === 'pdf' ? 'bg-rose-50 text-rose-700 border border-rose-100' : ($m->type === 'link' ? 'bg-sky-50 text-sky-700 border border-sky-100' : 'bg-amber-50 text-amber-700 border border-amber-100') }}">
                                        {{ $m->type }}
                                    </span>
                                    <h3 class="font-bold text-gray-900 text-base">{{ $m->title }}</h3>
                                </div>
                                @if ($m->description)
                                    <p class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ $m->description }}</p>
                                @endif
                                <p class="text-[11px] text-gray-400 mt-2">Diupload: {{ $m->created_at ? $m->created_at->translatedFormat('d F Y') : '-' }}</p>
                            </div>

                            <div class="flex-shrink-0 self-end sm:self-center">
                                @if ($m->file_path)
                                    @if ($m->type === 'link')
                                        <a href="{{ $m->file_path }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center space-x-1.5 bg-sky-600 hover:bg-sky-700 text-white text-xs font-medium px-4 py-2 rounded-xl transition shadow-sm">
                                            <span aria-hidden="true">&#8599;</span>
                                            <span>Buka Tautan Luar</span>
                                        </a>
                                    @else
                                        <a href="{{ asset('storage/' . $m->file_path) }}" target="_blank"
                                           class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium px-4 py-2 rounded-xl transition shadow-sm">
                                            <span aria-hidden="true">&#8250;</span>
                                            <span>Buka Dokumen</span>
                                        </a>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 2: TUGAS -->
    @if ($activeTab === 'tugas')
        <div class="space-y-4">
            <h2 class="text-base font-bold text-gray-900">Daftar Tugas</h2>
            @if ($assignments->isEmpty())
                <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-8 text-center text-gray-400 text-sm">
                    Belum ada tugas yang diberikan di kelas ini.
                </div>
            @else
                <div class="grid grid-cols-1 gap-4">
                    @foreach ($assignments as $a)
                        @php
                            $sub = $a->submissions->first();
                            $isLateDeadline = now()->gt($a->deadline);
                        @endphp
                        <div class="bg-white rounded-2xl border border-gray-200 p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 hover:border-emerald-300 transition">
                            <div class="min-w-0">
                                <h3 class="font-bold text-gray-900 text-lg">{{ $a->title }}</h3>
                                @if ($a->description)
                                    <p class="text-sm text-gray-600 mt-1 line-clamp-2">{{ $a->description }}</p>
                                @endif
                                <div class="flex flex-wrap items-center gap-3 text-xs text-gray-500 mt-3">
                                    <span>Batas Waktu: <strong class="{{ $isLateDeadline ? 'text-rose-600' : 'text-gray-800' }}">{{ $a->deadline ? $a->deadline->translatedFormat('d F Y, H:i') : '-' }}</strong></span>
                                    <span>&bull;</span>
                                    @if ($sub)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $sub->status === 'late' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                            Sudah Dikumpulkan ({{ $sub->status === 'late' ? 'Terlambat' : 'Tepat Waktu' }})
                                        </span>
                                        @if ($sub->grade !== null)
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800">
                                                Nilai: {{ $sub->grade }}/100
                                            </span>
                                        @else
                                            <span class="text-gray-400 text-xs italic">Menunggu penilaian</span>
                                        @endif
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                            Belum Dikumpulkan
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex-shrink-0">
                                <a href="{{ route('siswa.tugas.show', $a->id) }}"
                                   class="inline-block {{ $sub ? 'bg-gray-100 hover:bg-gray-200 text-gray-700' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }} text-sm font-medium px-4 py-2 rounded-xl transition shadow-sm">
                                    {{ $sub ? 'Lihat Jawaban &rarr;' : 'Kerjakan Tugas &rarr;' }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 3: ULANGAN -->
    @if ($activeTab === 'ulangan')
        <div class="space-y-4">
            <h2 class="text-base font-bold text-gray-900">Ulangan Online</h2>
            @if ($ujian->isEmpty())
                <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-8 text-center text-gray-400 text-sm">
                    Belum ada jadwal ulangan di kelas ini.
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ($ujian as $u)
                        @php
                            $hasil = $u->hasil->first();
                            $batasMulaiLewat = $u->deadline && now()->greaterThan($u->deadline);
                        @endphp
                        <div class="bg-white rounded-2xl border border-gray-200 p-5 flex flex-col justify-between hover:border-emerald-300 transition">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="px-2.5 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700">
                                        {{ $u->duration_minutes }} Menit
                                    </span>
                                    <span class="text-xs text-gray-500">
                                        {{ $u->soal_count }} Butir Soal
                                    </span>
                                </div>
                                <h3 class="font-bold text-gray-900 text-lg mb-2">{{ $u->title }}</h3>
                                @if ($u->deadline)
                                    <p class="text-xs text-gray-500">Batas terakhir mulai: <strong class="{{ $batasMulaiLewat ? 'text-rose-600' : 'text-gray-700' }}">{{ $u->deadline->translatedFormat('d F Y, H:i') }}</strong></p>
                                @else
                                    <p class="text-xs text-gray-500">Tidak ada batas waktu mulai.</p>
                                @endif
                            </div>

                            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between">
                                @if ($hasil)
                                    <div>
                                        <span class="text-xs text-gray-500 block">Status: Selesai</span>
                                        <span class="text-sm font-bold {{ $hasil->score >= 75 ? 'text-emerald-700' : 'text-rose-700' }}">
                                            Skor: {{ $hasil->score ?? 0 }}/100
                                        </span>
                                    </div>
                                    <span class="px-3 py-1.5 rounded-xl bg-gray-100 text-gray-400 text-xs font-medium cursor-not-allowed">
                                        Sudah Dikerjakan
                                    </span>
                                @else
                                    <span class="text-xs text-gray-500">Belum dikerjakan</span>
                                    @if ($batasMulaiLewat)
                                        <span class="px-3 py-1.5 rounded-xl bg-gray-100 text-gray-500 text-xs font-medium">
                                            Waktu Mulai Berakhir
                                        </span>
                                    @else
                                    <a href="{{ route('siswa.ujian.kerjakan', $u->id) }}"
                                       onclick="return confirm('Apakah Anda yakin ingin memulai ujian sekarang? Timer akan langsung berjalan!')"
                                       class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs px-4 py-2 rounded-xl transition shadow-sm">
                                        Mulai Ulangan &rarr;
                                    </a>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
