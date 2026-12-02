@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')
<div class="space-y-8">
    <!-- Header banner -->
    <div class="bg-gradient-to-r from-indigo-700 to-indigo-600 rounded-2xl p-6 text-white shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Halo, {{ Auth::user()->name }}!</h1>
            <p class="text-indigo-100 text-sm mt-1">Kelola rombel belajar, materi PIPAS, tugas, ujian CBT, dan rekap penilaian di sini.</p>
        </div>
        <div class="bg-white/10 backdrop-blur-md rounded-xl px-4 py-2 text-center text-xs text-indigo-100">
            <span class="block text-xl font-bold text-white">{{ $rombels->count() }}</span>
            <span>Rombel Diajar</span>
        </div>
    </div>

    <!-- Buat Rombel Form -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900 mb-3 flex items-center space-x-2">
            <span aria-hidden="true">+</span>
            <span>Buat Rombel / Kelas Baru</span>
        </h2>
        <form method="POST" action="{{ route('guru.rombel.store') }}" class="flex flex-col sm:flex-row gap-3">
            @csrf
            <input type="text" name="name" required value="{{ old('name') }}"
                   placeholder="Contoh: X TJKT 1 - PIPAS"
                   class="flex-1 px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
            <button type="submit"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-sm px-6 py-2.5 rounded-xl transition shadow-sm whitespace-nowrap">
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
            <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-8 text-center text-gray-500">
                <p class="font-medium text-base mb-1">Belum ada rombel yang dibuat.</p>
                <p class="text-xs">Gunakan formulir di atas untuk membuat kelas pertama Anda.</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($rombels as $r)
                    <div class="bg-white rounded-2xl border border-gray-200 hover:border-indigo-300 hover:shadow-md transition p-5 flex flex-col justify-between">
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
                                <div><strong>{{ $r->ujian_count }}</strong> Ujian CBT</div>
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

        <!-- Aktivitas Ujian CBT -->
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
            <h2 class="text-base font-bold text-gray-900 mb-4 flex items-center justify-between">
                <span>Aktivitas CBT Terbaru</span>
                <span class="text-xs text-gray-500 font-normal">Hasil ujian siswa</span>
            </h2>
            @if ($aktivitasUjian->isEmpty())
                <p class="text-xs text-gray-400 py-4 text-center">Belum ada aktivitas pengerjaan ujian oleh siswa.</p>
            @else
                <div class="space-y-3">
                    @foreach ($aktivitasUjian as $h)
                        <div class="p-3.5 rounded-xl border border-gray-100 bg-gray-50 flex items-center justify-between">
                            <div class="min-w-0 pr-3">
                                <p class="font-semibold text-sm text-gray-900 truncate">{{ $h->student->name ?? 'Siswa' }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    {{ $h->ujian->title ?? 'Ujian' }} ({{ $h->ujian->rombel->name ?? '' }})
                                </p>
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
