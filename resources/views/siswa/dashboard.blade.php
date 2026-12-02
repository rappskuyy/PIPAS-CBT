@extends('layouts.app')

@section('title', 'Dashboard Siswa')

@section('content')
<div class="space-y-8">
    <!-- Header banner -->
    <div class="relative isolate flex flex-col overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-600 to-teal-600 p-6 text-white shadow-card sm:flex-row sm:items-center sm:justify-between sm:p-8">
        <div class="relative z-10 max-w-2xl">
            <span class="inline-flex rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-emerald-50">RUANG BELAJAR PIPAS</span>
            <h1 class="mt-3 text-2xl font-bold sm:text-3xl">Halo, {{ Auth::user()->name }}!</h1>
            <p class="mt-2 text-sm leading-relaxed text-emerald-100">Selamat datang! Siap belajar dan mencoba hal baru hari ini?</p>
        </div>
        <div class="relative z-10 flex items-center justify-between gap-4 sm:justify-end">
            <div class="rounded-2xl bg-white/10 px-5 py-3 text-center text-xs text-emerald-100 backdrop-blur-md">
                <span class="block text-2xl font-bold text-white">{{ $rombels->count() }}</span>
                <span>Rombel diikuti</span>
            </div>
            <x-mascot src="pipas-mascot-happy.png" label="Maskot PIPAS merayakan semangat belajar" class="w-24 shrink-0" />
        </div>
        <div class="absolute -bottom-16 right-16 h-40 w-40 rounded-full bg-white/10" aria-hidden="true"></div>
    </div>

    <!-- Join Rombel Form -->
    <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold text-gray-900 mb-2 flex items-center space-x-2">
            <span aria-hidden="true">&bull;</span>
            <span>Gabung ke Kelas / Rombel Baru</span>
        </h2>
        <p class="text-xs text-gray-500 mb-4">Masukkan kode unik rombel 6-karakter yang diberikan oleh guru PIPAS Anda.</p>
        <form method="POST" action="{{ route('siswa.rombel.gabung') }}" class="flex flex-col sm:flex-row gap-3">
            @csrf
            <input type="text" name="kode" required value="{{ old('kode') }}"
                   placeholder="Contoh: A7X9K2"
                   class="flex-1 rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-mono uppercase focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
            <button type="submit"
                    class="whitespace-nowrap rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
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
            <div class="flex flex-col items-center rounded-3xl border border-dashed border-emerald-200 bg-emerald-50/50 p-8 text-center text-gray-500 sm:flex-row sm:gap-6 sm:text-left">
                <x-mascot src="pipas-mascot-wave.png" label="Maskot PIPAS menyemangati siswa" class="w-24 shrink-0" />
                <div>
                    <p class="font-medium text-base mb-1">Anda belum bergabung di kelas manapun.</p>
                    <p class="text-xs">Minta kode rombel kepada guru Anda lalu masukkan pada formulir di atas.</p>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($rombels as $r)
                    <div class="flex flex-col justify-between rounded-3xl border border-gray-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:border-emerald-200 hover:shadow-md">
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
                                    <span>Ulangan</span>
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
