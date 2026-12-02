@extends('layouts.app')

@section('title', 'Dashboard Siswa')

@section('content')
<div class="space-y-8">
    <!-- Header banner -->
    <div class="bg-gradient-to-r from-emerald-600 to-teal-600 rounded-2xl p-6 text-white shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Halo, {{ Auth::user()->name }}!</h1>
            <p class="text-emerald-100 text-sm mt-1">Selamat datang di ruang pembelajaran dan asesmen CBT PIPAS.</p>
        </div>
        <div class="bg-white/10 backdrop-blur-md rounded-xl px-4 py-2 text-center text-xs text-emerald-100">
            <span class="block text-xl font-bold text-white">{{ $rombels->count() }}</span>
            <span>Rombel Diikuti</span>
        </div>
    </div>

    <!-- Join Rombel Form -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900 mb-2 flex items-center space-x-2">
            <span aria-hidden="true">&bull;</span>
            <span>Gabung ke Kelas / Rombel Baru</span>
        </h2>
        <p class="text-xs text-gray-500 mb-4">Masukkan kode unik rombel 6-karakter yang diberikan oleh guru PIPAS Anda.</p>
        <form method="POST" action="{{ route('siswa.rombel.gabung') }}" class="flex flex-col sm:flex-row gap-3">
            @csrf
            <input type="text" name="kode" required value="{{ old('kode') }}"
                   placeholder="Contoh: A7X9K2"
                   class="flex-1 px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 text-sm font-mono uppercase">
            <button type="submit"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-sm px-6 py-2.5 rounded-xl transition shadow-sm whitespace-nowrap">
                Gabung Kelas
            </button>
        </form>
    </div>

    <!-- Grid Rombel Diikuti -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-gray-900">Kelas Belajar Saya</h2>
            <span class="text-xs text-gray-500">{{ $rombels->count() }} Kelas</span>
        </div>

        @if ($rombels->isEmpty())
            <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-8 text-center text-gray-500">
                <p class="font-medium text-base mb-1">Anda belum bergabung di kelas manapun.</p>
                <p class="text-xs">Minta kode rombel kepada guru Anda lalu masukkan pada formulir di atas.</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($rombels as $r)
                    <div class="bg-white rounded-2xl border border-gray-200 hover:border-emerald-300 hover:shadow-md transition p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                    {{ $r->mapel ?? 'PIPAS' }}
                                </span>
                                <span class="text-xs text-gray-500">
                                    Guru: <strong>{{ $r->teacher->name ?? '-' }}</strong>
                                </span>
                            </div>
                            <h3 class="font-bold text-gray-900 text-lg mb-2">{{ $r->name }}</h3>
                            <div class="grid grid-cols-3 gap-2 text-center text-xs text-gray-600 my-4 bg-gray-50 p-2.5 rounded-xl border border-gray-100">
                                <div>
                                    <span class="block font-bold text-gray-900 text-sm">{{ $r->materials_count }}</span>
                                    <span>Materi</span>
                                </div>
                                <div>
                                    <span class="block font-bold text-gray-900 text-sm">{{ $r->assignments_count }}</span>
                                    <span>Tugas</span>
                                </div>
                                <div>
                                    <span class="block font-bold text-gray-900 text-sm">{{ $r->ujian_count }}</span>
                                    <span>CBT</span>
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('siswa.rombel.show', $r->id) }}"
                           class="w-full text-center py-2 px-3 rounded-xl bg-gray-100 hover:bg-emerald-600 hover:text-white text-gray-700 text-sm font-medium transition">
                            Buka Kelas &rarr;
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
