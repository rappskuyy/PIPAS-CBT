@extends('layouts.app')

@section('title', $rombel->name)

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Title -->
    <div>
        <a href="{{ route('guru.dashboard') }}" class="text-xs text-indigo-600 font-semibold hover:underline flex items-center space-x-1 mb-2">
            <span>&larr;</span>
            <span>Kembali ke Dashboard Guru</span>
        </a>
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-gray-200 shadow-sm">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">
                        {{ $rombel->mapel ?? 'PIPAS' }}
                    </span>
                    <span class="text-xs text-gray-500">Guru: {{ Auth::user()->name }}</span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">{{ $rombel->name }}</h1>
            </div>
            <div class="flex items-center space-x-2 bg-indigo-50 border border-indigo-100 px-4 py-2.5 rounded-xl">
                <div class="text-xs text-indigo-700">
                    <span>Kode Gabung Siswa:</span>
                    <span class="font-mono font-bold text-base text-indigo-900 ml-1 select-all">{{ $rombel->join_code }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="border-b border-gray-200 flex space-x-6 overflow-x-auto text-sm font-medium">
        <a href="{{ route('guru.rombel.show', ['rombel' => $rombel->id, 'tab' => 'materi']) }}"
           class="py-3 px-1 border-b-2 transition whitespace-nowrap {{ $activeTab === 'materi' ? 'border-indigo-600 text-indigo-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            📚 Materi ({{ $materials->count() }})
        </a>
        <a href="{{ route('guru.rombel.show', ['rombel' => $rombel->id, 'tab' => 'tugas']) }}"
           class="py-3 px-1 border-b-2 transition whitespace-nowrap {{ $activeTab === 'tugas' ? 'border-indigo-600 text-indigo-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            📝 Tugas ({{ $assignments->count() }})
        </a>
        <a href="{{ route('guru.rombel.show', ['rombel' => $rombel->id, 'tab' => 'cbt']) }}"
           class="py-3 px-1 border-b-2 transition whitespace-nowrap {{ $activeTab === 'cbt' ? 'border-indigo-600 text-indigo-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            ⏱️ Ujian CBT ({{ $ujian->count() }})
        </a>
        <a href="{{ route('guru.rombel.show', ['rombel' => $rombel->id, 'tab' => 'nilai']) }}"
           class="py-3 px-1 border-b-2 transition whitespace-nowrap {{ $activeTab === 'nilai' ? 'border-indigo-600 text-indigo-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
            📊 Rekap Nilai Siswa ({{ $students->count() }})
        </a>
    </div>

    <!-- TAB 1: MATERI -->
    @if ($activeTab === 'materi')
        <div class="space-y-6">
            <!-- Form Upload Materi -->
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
                <h2 class="text-base font-bold text-gray-900 mb-4">Tambah Materi Pembelajaran</h2>
                <form method="POST" action="{{ route('guru.materi.store', $rombel->id) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Judul Materi</label>
                        <input type="text" name="title" required value="{{ old('title') }}" placeholder="Contoh: Modul 1 - Klasifikasi Materi dan Perubahannya"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Deskripsi / Catatan (Opsional)</label>
                        <textarea name="description" rows="2" placeholder="Tuliskan petunjuk atau rangkuman singkat materi..."
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">{{ old('description') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Tipe Materi</label>
                            <select name="type" id="materiTypeSelect" onchange="toggleMateriInputs(this.value)"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                                <option value="text">Teks / Penjelasan</option>
                                <option value="pdf">File Dokumen (PDF, PPT, Word, dll)</option>
                                <option value="link">Tautan Luar / Video (URL)</option>
                            </select>
                        </div>

                        <div id="fileInputContainer" class="hidden">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Unggah File Materi</label>
                            <input type="file" name="file"
                                   class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        </div>

                        <div id="linkInputContainer" class="hidden">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">URL Tautan / Video YouTube</label>
                            <input type="url" name="link" placeholder="https://..."
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-sm px-5 py-2.5 rounded-xl transition shadow-sm">
                            Simpan Materi
                        </button>
                    </div>
                </form>
            </div>

            <!-- List Materi -->
            <div class="space-y-4">
                <h3 class="text-base font-bold text-gray-900">Daftar Materi di Rombel Ini</h3>
                @if ($materials->isEmpty())
                    <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-8 text-center text-gray-400">
                        Belum ada materi pembelajaran yang diunggah.
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-3">
                        @foreach ($materials as $m)
                            <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 hover:border-gray-300 transition">
                                <div class="min-w-0">
                                    <div class="flex items-center space-x-2">
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase {{ $m->type === 'pdf' ? 'bg-rose-50 text-rose-700 border border-rose-100' : ($m->type === 'link' ? 'bg-sky-50 text-sky-700 border border-sky-100' : 'bg-amber-50 text-amber-700 border border-amber-100') }}">
                                            {{ $m->type }}
                                        </span>
                                        <h4 class="font-bold text-gray-900 text-base">{{ $m->title }}</h4>
                                    </div>
                                    @if ($m->description)
                                        <p class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ $m->description }}</p>
                                    @endif
                                    @if ($m->file_path)
                                        <div class="mt-2">
                                            @if ($m->type === 'link')
                                                <a href="{{ $m->file_path }}" target="_blank" rel="noopener noreferrer" class="text-xs text-indigo-600 font-medium hover:underline inline-flex items-center space-x-1">
                                                    <span>🔗 Buka Tautan Luar</span>
                                                </a>
                                            @else
                                                <a href="{{ asset('storage/' . $m->file_path) }}" target="_blank" class="text-xs text-indigo-600 font-medium hover:underline inline-flex items-center space-x-1">
                                                    <span>📄 Buka / Unduh Dokumen</span>
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                <div class="flex items-center space-x-2 self-end sm:self-center">
                                    <form method="POST" action="{{ route('guru.materi.destroy', $m->id) }}" onsubmit="return confirm('Yakin ingin menghapus materi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs bg-rose-50 hover:bg-rose-100 text-rose-600 px-3 py-1.5 rounded-lg font-medium transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- TAB 2: TUGAS -->
    @if ($activeTab === 'tugas')
        <div class="space-y-6">
            <!-- Form Buat Tugas Baru -->
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
                <h2 class="text-base font-bold text-gray-900 mb-4">Buat Tugas Baru</h2>
                <form method="POST" action="{{ route('guru.tugas.store', $rombel->id) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Judul Tugas</label>
                        <input type="text" name="title" required value="{{ old('title') }}" placeholder="Contoh: Laporan Eksperimen Campuran Homogen dan Heterogen"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Deskripsi / Petunjuk Pengerjaan</label>
                        <textarea name="description" rows="3" placeholder="Tuliskan instruksi tugas secara rinci..."
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">{{ old('description') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Batas Waktu (Deadline)</label>
                            <input type="datetime-local" name="deadline" required value="{{ old('deadline') }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">File Lembar Kerja / Lampiran (Opsional)</label>
                            <input type="file" name="file"
                                   class="w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-sm px-5 py-2.5 rounded-xl transition shadow-sm">
                            Buat Tugas
                        </button>
                    </div>
                </form>
            </div>

            <!-- List Tugas -->
            <div class="space-y-4">
                <h3 class="text-base font-bold text-gray-900">Daftar Tugas</h3>
                @if ($assignments->isEmpty())
                    <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-8 text-center text-gray-400">
                        Belum ada tugas yang dibuat untuk rombel ini.
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4">
                        @foreach ($assignments as $a)
                            <div class="bg-white rounded-2xl border border-gray-200 p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 hover:border-gray-300 transition">
                                <div class="min-w-0">
                                    <h4 class="font-bold text-gray-900 text-lg">{{ $a->title }}</h4>
                                    @if ($a->description)
                                        <p class="text-sm text-gray-600 mt-1 line-clamp-2">{{ $a->description }}</p>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-gray-500 mt-3">
                                        <span>⏰ Deadline: <strong class="text-gray-700">{{ $a->deadline ? $a->deadline->translatedFormat('d F Y, H:i') : '-' }}</strong></span>
                                        <span>&bull;</span>
                                        <span>📥 Terkumpul: <strong class="text-gray-900">{{ $a->submissions_count }}</strong></span>
                                        @if ($a->belum_dinilai > 0)
                                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-700">
                                                {{ $a->belum_dinilai }} perlu dinilai
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex-shrink-0">
                                    <a href="{{ route('guru.tugas.show', $a->id) }}"
                                       class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-xl transition shadow-sm">
                                        Periksa & Nilai &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- TAB 3: CBT / UJIAN -->
    @if ($activeTab === 'cbt')
        <div class="space-y-6">
            <!-- Form Buat CBT Baru -->
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
                <h2 class="text-base font-bold text-gray-900 mb-4">Buat Ujian CBT Baru</h2>
                <form method="POST" action="{{ route('guru.ujian.store', $rombel->id) }}" class="space-y-5" id="cbtForm">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Judul Ujian CBT</label>
                            <input type="text" name="title" required value="{{ old('title') }}" placeholder="Contoh: Asesmen Sumatif Bab Zat dan Perubahannya"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Durasi Pengerjaan (Menit)</label>
                            <input type="number" name="duration_minutes" required value="{{ old('duration_minutes', 60) }}" min="1" max="300"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                        </div>
                    </div>

                    <!-- Soal Container -->
                    <div class="space-y-4 pt-2">
                        <div class="flex items-center justify-between border-b pb-2">
                            <h3 class="text-sm font-bold text-gray-900">Daftar Soal Ujian</h3>
                            <button type="button" onclick="tambahSoal()" class="text-xs bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold px-3 py-1.5 rounded-lg transition">
                                + Tambah Soal
                            </button>
                        </div>

                        <div id="soalList" class="space-y-4">
                            <!-- Soal Default 1 -->
                            <div class="soal-item border border-gray-200 rounded-xl p-4 bg-gray-50 space-y-3" data-index="0">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-700 soal-number">Soal 1</span>
                                    <select name="questions[0][type]" onchange="toggleSoalType(this)" class="text-xs border rounded-lg px-2 py-1 bg-white">
                                        <option value="mc">Pilihan Ganda</option>
                                        <option value="essay">Esai</option>
                                    </select>
                                </div>
                                <textarea name="questions[0][question]" required rows="2" placeholder="Tuliskan teks pertanyaan di sini..."
                                          class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>

                                <div class="mc-options space-y-2">
                                    <p class="text-[11px] text-gray-500">Pilihan Jawaban (A, B, C, D):</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <input type="text" name="questions[0][options][]" placeholder="Pilihan A" class="text-xs px-3 py-2 rounded-lg border border-gray-300">
                                        <input type="text" name="questions[0][options][]" placeholder="Pilihan B" class="text-xs px-3 py-2 rounded-lg border border-gray-300">
                                        <input type="text" name="questions[0][options][]" placeholder="Pilihan C" class="text-xs px-3 py-2 rounded-lg border border-gray-300">
                                        <input type="text" name="questions[0][options][]" placeholder="Pilihan D" class="text-xs px-3 py-2 rounded-lg border border-gray-300">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-emerald-700 mb-0.5">Kunci Jawaban Benar (Ketik sama persis dengan salah satu opsi):</label>
                                        <input type="text" name="questions[0][correct_answer]" placeholder="Salin jawaban yang benar di sini"
                                               class="text-xs px-3 py-2 rounded-lg border border-emerald-300 bg-emerald-50/50 w-full">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
                        <button type="button" onclick="tambahSoal()" class="text-xs text-indigo-600 font-semibold hover:underline">
                            + Tambah Soal Lagi
                        </button>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-sm px-6 py-2.5 rounded-xl transition shadow-sm">
                            Simpan Ujian CBT
                        </button>
                    </div>
                </form>
            </div>

            <!-- List CBT -->
            <div class="space-y-4">
                <h3 class="text-base font-bold text-gray-900">Ujian CBT Aktif</h3>
                @if ($ujian->isEmpty())
                    <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-8 text-center text-gray-400">
                        Belum ada ujian CBT yang dibuat di rombel ini.
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($ujian as $u)
                            <div class="bg-white rounded-2xl border border-gray-200 p-5 flex flex-col justify-between hover:border-gray-300 transition">
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-indigo-50 text-indigo-700">
                                            ⏱️ {{ $u->duration_minutes }} Menit
                                        </span>
                                        <span class="text-xs text-gray-500">
                                            {{ $u->soal_count }} Butir Soal
                                        </span>
                                    </div>
                                    <h4 class="font-bold text-gray-900 text-lg mb-2">{{ $u->title }}</h4>
                                </div>
                                <div class="mt-4 pt-3 border-t border-gray-100 text-xs text-gray-500 flex items-center justify-between">
                                    <span>Sudah selesai: <strong>{{ $u->hasil_count }} siswa</strong></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- TAB 4: REKAP NILAI -->
    @if ($activeTab === 'nilai')
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Rekapitulasi Penilaian Siswa</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Nilai tugas dan skor ujian CBT gabungan per siswa</p>
                    </div>
                    <a href="{{ route('guru.rombel.export-nilai', $rombel->id) }}"
                       class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs px-4 py-2 rounded-xl transition shadow-sm">
                        <span>📥</span>
                        <span>Unduh Excel / CSV</span>
                    </a>
                </div>

                @if ($students->isEmpty())
                    <div class="text-center py-8 text-gray-400 text-sm">
                        Belum ada siswa yang bergabung di rombel ini.
                    </div>
                @else
                    <div class="overflow-x-auto border border-gray-200 rounded-xl">
                        <table class="w-full text-xs text-left border-collapse">
                            <thead class="bg-gray-50 text-gray-700 border-b border-gray-200 font-semibold uppercase">
                                <tr>
                                    <th class="py-3 px-3 w-12 text-center">No</th>
                                    <th class="py-3 px-4 min-w-[150px]">Nama Siswa</th>
                                    @foreach ($tugasList as $t)
                                        <th class="py-3 px-3 text-center min-w-[100px] text-indigo-700 bg-indigo-50/50">
                                            Tugas: {{ $t->title }}
                                        </th>
                                    @endforeach
                                    @foreach ($ujianList as $u)
                                        <th class="py-3 px-3 text-center min-w-[100px] text-emerald-700 bg-emerald-50/50">
                                            CBT: {{ $u->title }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($students as $index => $s)
                                    @php
                                        $subMap = $s->submissions->pluck('grade', 'assignment_id')->all();
                                        $examMap = $s->hasilUjian->pluck('score', 'ujian_id')->all();
                                    @endphp
                                    <tr class="hover:bg-gray-50/80 transition">
                                        <td class="py-3 px-3 text-center text-gray-500">{{ $index + 1 }}</td>
                                        <td class="py-3 px-4 font-semibold text-gray-900">
                                            {{ $s->name }}
                                            <span class="block text-[10px] text-gray-400 font-normal">{{ $s->email }}</span>
                                        </td>
                                        @foreach ($tugasList as $t)
                                            <td class="py-3 px-3 text-center font-medium">
                                                @if (isset($subMap[$t->id]) && $subMap[$t->id] !== null)
                                                    <span class="px-2 py-0.5 rounded font-bold text-gray-900">{{ $subMap[$t->id] }}</span>
                                                @else
                                                    <span class="text-gray-300">-</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        @foreach ($ujianList as $u)
                                            <td class="py-3 px-3 text-center font-bold">
                                                @if (isset($examMap[$u->id]) && $examMap[$u->id] !== null)
                                                    <span class="px-2 py-0.5 rounded {{ $examMap[$u->id] >= 75 ? 'text-emerald-700 bg-emerald-50' : 'text-rose-700 bg-rose-50' }}">
                                                        {{ $examMap[$u->id] }}
                                                    </span>
                                                @else
                                                    <span class="text-gray-300 font-normal">-</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function toggleMateriInputs(type) {
    var fileDiv = document.getElementById('fileInputContainer');
    var linkDiv = document.getElementById('linkInputContainer');
    if (!fileDiv || !linkDiv) return;

    if (type === 'pdf') {
        fileDiv.classList.remove('hidden');
        linkDiv.classList.add('hidden');
    } else if (type === 'link') {
        fileDiv.classList.add('hidden');
        linkDiv.classList.remove('hidden');
    } else {
        fileDiv.classList.add('hidden');
        linkDiv.classList.add('hidden');
    }
}

function toggleSoalType(select) {
    var parent = select.closest('.soal-item');
    var mcDiv = parent.querySelector('.mc-options');
    if (mcDiv) {
        if (select.value === 'mc') {
            mcDiv.classList.remove('hidden');
        } else {
            mcDiv.classList.add('hidden');
        }
    }
}

var soalCount = 1;
function tambahSoal() {
    var container = document.getElementById('soalList');
    var idx = soalCount++;
    var html = `
        <div class="soal-item border border-gray-200 rounded-xl p-4 bg-gray-50 space-y-3" data-index="${idx}">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-gray-700 soal-number">Soal ${idx + 1}</span>
                <div class="flex items-center space-x-2">
                    <select name="questions[${idx}][type]" onchange="toggleSoalType(this)" class="text-xs border rounded-lg px-2 py-1 bg-white">
                        <option value="mc">Pilihan Ganda</option>
                        <option value="essay">Esai</option>
                    </select>
                    <button type="button" onclick="this.closest('.soal-item').remove()" class="text-rose-600 hover:text-rose-800 text-xs font-semibold px-2 py-1">
                        Hapus
                    </button>
                </div>
            </div>
            <textarea name="questions[${idx}][question]" required rows="2" placeholder="Tuliskan teks pertanyaan di sini..."
                      class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>

            <div class="mc-options space-y-2">
                <p class="text-[11px] text-gray-500">Pilihan Jawaban (A, B, C, D):</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <input type="text" name="questions[${idx}][options][]" placeholder="Pilihan A" class="text-xs px-3 py-2 rounded-lg border border-gray-300">
                    <input type="text" name="questions[${idx}][options][]" placeholder="Pilihan B" class="text-xs px-3 py-2 rounded-lg border border-gray-300">
                    <input type="text" name="questions[${idx}][options][]" placeholder="Pilihan C" class="text-xs px-3 py-2 rounded-lg border border-gray-300">
                    <input type="text" name="questions[${idx}][options][]" placeholder="Pilihan D" class="text-xs px-3 py-2 rounded-lg border border-gray-300">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-emerald-700 mb-0.5">Kunci Jawaban Benar (Ketik sama persis dengan salah satu opsi):</label>
                    <input type="text" name="questions[${idx}][correct_answer]" placeholder="Salin jawaban yang benar di sini"
                           class="text-xs px-3 py-2 rounded-lg border border-emerald-300 bg-emerald-50/50 w-full">
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
}
</script>
@endpush
