@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')
<div class="space-y-8">
    <!-- Header banner -->
    <div class="relative isolate flex flex-col overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-700 to-indigo-600 p-6 text-white shadow-card sm:flex-row sm:items-center sm:justify-between sm:p-8">
        <div class="relative z-10 max-w-2xl">
            <span class="inline-flex rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-indigo-100">RUANG GURU PIPAS</span>
            <h1 class="mt-3 text-2xl font-bold sm:text-3xl">Halo, {{ Auth::user()->name }}!</h1>
            <p class="mt-2 text-sm leading-relaxed text-blue-100">Kelola rombel, materi, tugas, ulangan, dan rekap penilaian dalam satu tempat.</p>
        </div>
        <div class="relative z-10 flex items-center justify-between gap-4 sm:justify-end">
            <div class="rounded-2xl bg-white/10 px-5 py-3 text-center text-xs text-indigo-100 backdrop-blur-md">
                <span class="block text-2xl font-bold text-white">{{ $rombels->count() }}</span>
                <span>Rombel diajar</span>
            </div>
            <x-mascot src="pipas-mascot-laptop.png" label="Maskot PIPAS belajar menggunakan laptop" class="w-24 shrink-0" />
        </div>
        <div class="absolute -bottom-16 right-16 h-40 w-40 rounded-full bg-white/10" aria-hidden="true"></div>
    </div>

    <!-- Buat Rombel Form -->
    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900 mb-3 flex items-center space-x-2">
            <span aria-hidden="true">+</span>
            <span>Buat Rombel / Kelas Baru</span>
        </h2>
        <form method="POST" action="{{ route('guru.rombel.store') }}" class="flex flex-col sm:flex-row gap-3">
            @csrf
            <input type="text" name="name" required value="{{ old('name') }}"
                   placeholder="Contoh: X TJKT 1 - PIPAS"
                   class="flex-1 rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            <button type="submit"
                    class="whitespace-nowrap rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                Buat Rombel
            </button>
        </form>
    </div>

    <!-- Grid Rombel -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-gray-900">Rombel Saya</h2>
            <span class="text-xs text-gray-500">{{ $rombels->count() }} Rombel Aktif</span>
        </div>

        @if ($rombels->isEmpty())
            <div class="flex flex-col items-center rounded-3xl border border-dashed border-indigo-200 bg-indigo-50/50 p-8 text-center text-gray-500 sm:flex-row sm:gap-6 sm:text-left">
                <x-mascot src="pipas-mascot-wave.png" label="Maskot PIPAS menyapa" class="w-24 shrink-0" />
                <div>
                    <p class="font-medium text-base mb-1">Belum ada rombel yang dibuat.</p>
                    <p class="text-xs">Gunakan formulir di atas untuk membuat kelas pertama Anda.</p>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($rombels as $r)
                    <div class="flex flex-col justify-between rounded-3xl border border-gray-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:border-indigo-200 hover:shadow-md">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                    {{ $r->mapel ?? 'PIPAS' }}
                                </span>
                                <div class="text-xs text-gray-500 font-mono bg-gray-50 px-2 py-1 rounded border border-gray-200" title="Kode Gabung Rombel">
                                    Kode: <strong class="text-indigo-600 font-bold select-all">{{ $r->join_code }}</strong>
                                </div>
                            </div>
                            <h3 class="font-bold text-gray-900 text-lg mb-2">{{ $r->name }}</h3>
                            <div class="grid grid-cols-2 gap-2 text-xs text-gray-600 my-4 bg-gray-50 p-3 rounded-xl border border-gray-100">
                                <div><strong>{{ $r->students_count }}</strong> Siswa</div>
                                <div><strong>{{ $r->materials_count }}</strong> Materi</div>
                                <div><strong>{{ $r->assignments_count }}</strong> Tugas</div>
                                <div><strong>{{ $r->ujian_count }}</strong> Ulangan</div>
                            </div>
                        </div>
                        <a href="{{ route('guru.rombel.show', $r->id) }}"
                           class="w-full text-center py-2 px-3 rounded-xl bg-gray-100 hover:bg-indigo-600 hover:text-white text-gray-700 text-sm font-medium transition">
                            Kelola Rombel &rarr;
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Antrean Tugas & Aktivitas Ujian -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Antrean Tugas -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
            <h2 class="text-base font-bold text-gray-900 mb-4 flex items-center justify-between">
                <span>Antrean Penilaian Tugas</span>
                <span class="text-xs text-indigo-600 font-normal">Perlu dinilai</span>
            </h2>
            @if ($antreanTugas->isEmpty())
                <p class="text-xs text-gray-400 py-4 text-center">Belum ada tugas yang dibuat di rombel Anda.</p>
            @else
                <div class="space-y-3">
                    @foreach ($antreanTugas as $t)
                        <div class="p-3.5 rounded-xl border border-gray-100 bg-gray-50 flex items-center justify-between hover:bg-gray-100 transition">
                            <div class="min-w-0 pr-3">
                                <p class="font-semibold text-sm text-gray-900 truncate">{{ $t->title }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    {{ $t->rombel->name ?? 'Rombel' }} &bull;
                                    Terkumpul: <strong>{{ $t->submissions_count }}</strong> siswa
                                </p>
                            </div>
                            <div class="flex items-center space-x-2 flex-shrink-0">
                                @if ($t->belum_dinilai > 0)
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-amber-100 text-amber-700">
                                        {{ $t->belum_dinilai }} belum dinilai
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-700">
                                        Semua dinilai
                                    </span>
                                @endif
                                <a href="{{ route('guru.tugas.show', $t->id) }}" class="text-xs text-indigo-600 font-medium hover:underline">
                                    Buka &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Aktivitas Ulangan -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
            <h2 class="text-base font-bold text-gray-900 mb-4 flex items-center justify-between">
                <span>Aktivitas Ulangan Terbaru</span>
                <span class="text-xs text-gray-500 font-normal">Hasil ulangan siswa</span>
            </h2>
            @if ($aktivitasUjian->isEmpty())
                <p class="text-xs text-gray-400 py-4 text-center">Belum ada aktivitas pengerjaan ulangan oleh siswa.</p>
            @else
                <div class="space-y-3">
                    @foreach ($aktivitasUjian as $h)
                        <div class="p-3.5 rounded-xl border border-gray-100 bg-gray-50 flex items-center justify-between">
                            <div class="min-w-0 pr-3">
                                <p class="font-semibold text-sm text-gray-900 truncate">{{ $h->student->name ?? 'Siswa' }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    {{ $h->ujian->title ?? 'Ujian' }} ({{ $h->ujian->rombel->name ?? '' }})
                                </p>
                                @if ($h->violations_count > 0)
                                    <p class="mt-1 text-[11px] font-semibold text-rose-700">
                                        {{ $h->violations_count }} pelanggaran terdeteksi
                                        @if ($h->violations_count > 3)
                                            &bull; jawaban dikumpulkan otomatis
                                        @endif
                                    </p>
                                @endif
                            </div>
                            <div class="text-right flex-shrink-0">
                                <span class="px-2.5 py-1 rounded-lg text-sm font-bold {{ $h->score >= 75 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $h->score ?? 0 }}
                                </span>
                                <p class="text-[10px] text-gray-400 mt-1">{{ $h->submitted_at ? $h->submitted_at->diffForHumans() : '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
