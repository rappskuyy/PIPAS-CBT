@extends('layouts.app')

@section('title', 'Kelola Soal: ' . $ujian->title)

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('guru.rombel.show', ['rombel' => $ujian->rombel_id, 'tab' => 'ulangan']) }}"
           class="text-xs text-indigo-600 font-semibold hover:underline flex items-center space-x-1 mb-2">
            <span>&larr;</span>
            <span>Kembali ke Ulangan {{ $ujian->rombel->name }}</span>
        </a>

        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="px-2.5 py-0.5 rounded text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">
                        {{ $ujian->rombel->name }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700">
                        {{ $ujian->duration_minutes }} Menit
                    </span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mt-1">{{ $ujian->title }}</h1>
            </div>
            <div class="flex items-center space-x-3 text-xs text-gray-600 bg-gray-50 px-4 py-2.5 rounded-xl border border-gray-100">
                <span><strong>{{ $ujian->soal->count() }}</strong> Soal</span>
                <span>&bull;</span>
                <span><strong>{{ $ujian->hasil_count }}</strong> Siswa Selesai</span>
            </div>
        </div>
    </div>

    @php
        $jumlahPeserta = $ujian->rombel->students_count;
        $jumlahBelum = max(0, $jumlahPeserta - $ujian->hasil_count);
        $persentaseSelesai = $jumlahPeserta > 0 ? min(100, (int) round(($ujian->hasil_count / $jumlahPeserta) * 100)) : 0;
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-gray-200 p-5">
            <p class="text-sm text-gray-500">Total Peserta</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ $jumlahPeserta }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-100 p-5">
            <p class="text-sm text-gray-500">Sudah Mengerjakan</p>
            <p class="mt-1 text-2xl font-bold text-emerald-700">{{ $ujian->hasil_count }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-amber-100 p-5">
            <p class="text-sm text-gray-500">Belum Mengerjakan</p>
            <p class="mt-1 text-2xl font-bold text-amber-700">{{ $jumlahBelum }}</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl border border-gray-200 p-5">
        <div class="flex items-center justify-between text-sm">
            <span class="font-semibold text-gray-700">Progres Pengerjaan</span>
            <span class="text-gray-500">{{ $persentaseSelesai }}%</span>
        </div>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-label="Progres pengerjaan ulangan" aria-valuenow="{{ $persentaseSelesai }}" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $persentaseSelesai }}%"></div>
        </div>
    </div>

    <!-- Tambah / Import Soal Baru ke Ujian Ini -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <h2 class="text-base font-bold text-gray-900 mb-4">Tambah atau Import Soal ke Asesmen Ini</h2>

        <form method="POST" action="{{ route('guru.ujian.soal.store', $ujian->id) }}" class="space-y-5">
            @csrf

            @include('guru.partials.soal-import-panel')

            <div class="space-y-4 pt-2">
                <div class="flex items-center justify-between border-b pb-2">
                    <h3 class="text-sm font-bold text-gray-900">Daftar Soal Baru yang Akan Ditambahkan</h3>
                    <button type="button" onclick="tambahSoal()" class="text-xs bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold px-3 py-1.5 rounded-lg transition">
                        + Tambah Soal Manual
                    </button>
                </div>

                <div id="soalList" class="space-y-4">
                    @include('guru.partials.soal-starter-card')
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
                <button type="button" onclick="tambahSoal()" class="text-xs text-indigo-600 font-semibold hover:underline">
                    + Tambah Soal Lagi
                </button>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-sm px-6 py-2.5 rounded-xl transition shadow-sm">
                    Simpan Soal ke Ujian
                </button>
            </div>
        </form>
    </div>

    <!-- Daftar Soal Tersimpan -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-4">
        <h2 class="text-base font-bold text-gray-900">Daftar Soal Tersimpan ({{ $ujian->soal->count() }})</h2>

        @if ($ujian->soal->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-gray-400 text-sm">
                Belum ada soal di ujian ini. Tambahkan atau impor soal menggunakan formulir di atas.
            </div>
        @else
            <div class="space-y-3">
                @foreach ($ujian->soal as $index => $item)
                    <div class="rounded-xl border border-gray-200 bg-gray-50/60 p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center space-x-2">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-indigo-100 text-indigo-800 font-bold text-xs">
                                    {{ $index + 1 }}
                                </span>
                                <span class="text-xs px-2 py-0.5 rounded-full font-semibold {{ $item->type === 'mc' ? 'bg-indigo-50 text-indigo-700 border border-indigo-100' : 'bg-amber-50 text-amber-700 border border-amber-100' }}">
                                    {{ $item->type === 'mc' ? 'Pilihan Ganda' : 'Esai' }}
                                </span>
                            </div>

                            <form method="POST" action="{{ route('guru.soal.destroy', $item->id) }}" onsubmit="return confirm('Yakin ingin menghapus soal nomor {{ $index + 1 }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs bg-rose-50 hover:bg-rose-100 text-rose-600 px-2.5 py-1 rounded-lg font-medium transition">
                                    Hapus
                                </button>
                            </form>
                        </div>

                        <p class="text-sm text-gray-900 font-medium whitespace-pre-line">{{ $item->question }}</p>

                        @if ($item->type === 'mc' && ! empty($item->options))
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 pt-1">
                                @foreach ($item->options as $optIndex => $opt)
                                    @php
                                        $isCorrect = $item->correct_answer !== null && trim($item->correct_answer) === trim($opt);
                                        $letter = chr(65 + $optIndex);
                                    @endphp
                                    <div class="text-xs px-3 py-1.5 rounded-lg border {{ $isCorrect ? 'bg-emerald-50 border-emerald-300 text-emerald-900 font-semibold' : 'bg-white border-gray-200 text-gray-700' }}">
                                        <span class="font-bold mr-1">{{ $letter }}.</span>
                                        <span>{{ $opt }}</span>
                                        @if ($isCorrect)
                                            <span class="ml-1 text-[10px] text-emerald-700">(Kunci)</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@include('guru.partials.soal-builder-scripts')
@endpush
