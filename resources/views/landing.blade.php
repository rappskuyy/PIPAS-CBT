<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PIPAS SPACE - Belajar IPA & IPS bersama Bu Nurul</title>
    <meta name="description" content="PIPAS SPACE: platform belajar IPA dan IPS bersama Bu Nurul. Materi, tugas, dan ulangan online dalam satu tempat.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="bg-white font-body text-ink-600 antialiased">

{{-- Progress baca --}}
<div id="progress" class="fixed left-0 top-0 z-[60] h-[3px] w-0 bg-primary-500"></div>

{{-- ============ 1. NAVBAR ============ --}}
<header id="navbar" class="fixed inset-x-0 top-0 z-50 animate-riseIn transition-all duration-300">
    <div class="mx-auto flex h-[68px] max-w-[1120px] items-center justify-between px-4 sm:px-6">
        <a href="#beranda" class="flex items-center gap-2 font-display text-xl font-extrabold text-ink-900">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-primary-500 text-white shadow-btn">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 6.25v13M12 6.25C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5c1.7 0 3.3.5 4.5 1.25v13c-1.2-.75-2.8-1.25-4.5-1.25s-3.3.5-4.5 1.25"/></svg>
            </span>
            <span>Pipas<span class="text-primary-500">Space</span></span>
        </a>
        <nav class="hidden items-center gap-8 text-sm font-medium md:flex" aria-label="Menu utama">
            <a class="nav-link hover:text-primary-500" href="#beranda">Beranda</a>
            <a class="nav-link hover:text-primary-500" href="#mapel">Mata Pelajaran</a>
            <a class="nav-link hover:text-primary-500" href="#bu-nurul">Bu Nurul</a>
            <a class="nav-link hover:text-primary-500" href="#kontak">Kontak</a>
        </nav>
        <div class="hidden items-center gap-3 md:flex">
            <a href="{{ route('login') }}" class="btn-ghost !px-5 !py-2.5 text-sm">Masuk</a>
            <a href="{{ route('register') }}" class="btn-primary !px-5 !py-2.5 text-sm">Daftar</a>
        </div>
        <button id="menuBtn" class="grid h-11 w-11 place-items-center rounded-full border border-line bg-white md:hidden" aria-label="Buka menu" aria-expanded="false" aria-controls="mobileMenu">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
    </div>
</header>

{{-- Menu mobile --}}
<div id="overlay" class="fixed inset-0 z-[55] hidden bg-ink-900/40 backdrop-blur-sm"></div>
<aside id="mobileMenu" class="fixed right-0 top-0 z-[56] h-full w-72 translate-x-full bg-white p-6 shadow-2xl transition-transform duration-300 md:hidden" aria-label="Menu seluler">
    <button id="menuClose" class="mb-6 ml-auto grid h-11 w-11 place-items-center rounded-full border border-line" aria-label="Tutup menu">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
    <nav class="flex flex-col gap-1 font-medium text-ink-900">
        <a class="mnav rounded-xl px-4 py-3 hover:bg-primary-50" href="#beranda">Beranda</a>
        <a class="mnav rounded-xl px-4 py-3 hover:bg-primary-50" href="#mapel">Mata Pelajaran</a>
        <a class="mnav rounded-xl px-4 py-3 hover:bg-primary-50" href="#bu-nurul">Bu Nurul</a>
        <a class="mnav rounded-xl px-4 py-3 hover:bg-primary-50" href="#kontak">Kontak</a>
    </nav>
    <div class="mt-6 grid gap-3">
        <a href="{{ route('login') }}" class="btn-ghost">Masuk</a>
        <a href="{{ route('register') }}" class="btn-primary">Daftar</a>
    </div>
</aside>

<main>
{{-- ============ 2. HERO ============ --}}
<section id="beranda" class="relative overflow-hidden bg-gradient-to-b from-[#DCEEFF] to-white pb-28 pt-28 lg:pb-36 lg:pt-32">
    {{-- awan dekoratif (parallax) --}}
    <div class="parallax absolute -left-10 top-24 h-24 w-56 rounded-full bg-white/70 blur-sm" data-speed="0.12" aria-hidden="true"></div>
    <div class="parallax absolute right-10 top-40 hidden h-20 w-44 rounded-full bg-white/70 blur-sm md:block" data-speed="0.2" aria-hidden="true"></div>
    <div class="parallax absolute bottom-24 left-1/3 hidden h-16 w-40 rounded-full bg-white/60 blur-sm md:block" data-speed="0.16" aria-hidden="true"></div>

    <div class="relative mx-auto grid max-w-[1120px] items-center gap-12 px-4 sm:px-6 lg:grid-cols-2">
        <div>
            <span class="pill animate-riseIn">Platform belajar IPA &amp; IPS</span>
            <h1 class="mt-5 font-display text-4xl font-extrabold leading-[1.15] text-ink-900 sm:text-5xl lg:text-[60px]">
                <span class="block animate-riseIn" style="animation-delay:.1s">Belajar <span class="text-ipa-500">IPA</span> &amp; <span class="text-ips-500">IPS</span></span>
                <span class="block animate-riseIn" style="animation-delay:.2s">jadi lebih
                    <span class="relative inline-block text-primary-500">seru
                        <svg class="squiggle absolute -bottom-2 left-0 w-full" viewBox="0 0 200 14" fill="none" aria-hidden="true"><path class="animate-draw" d="M3 9c30-8 60 4 95-2s60-3 98 0" stroke="#FFB020" stroke-width="4" stroke-linecap="round"/></svg>
                    </span>
                </span>
                <span class="block animate-riseIn" style="animation-delay:.3s">bersama PIPAS SPACE</span>
            </h1>
            <p class="mt-6 max-w-md text-base leading-relaxed animate-riseIn sm:text-lg" style="animation-delay:.4s">
                Satu platform, satu guru yang mendampingi: <strong class="text-ink-900">Bu Nurul</strong>. Materi, tugas, dan ulangan online dalam satu tempat.
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-4 animate-riseIn" style="animation-delay:.5s">
                <a href="{{ route('register') }}" class="btn-primary group">Mulai Belajar
                    <svg class="h-4 w-4 transition group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
                <a href="#cara-kerja" class="grid h-12 w-12 animate-pulseRing place-items-center rounded-full bg-accent-400 text-ink-900 transition hover:scale-110" aria-label="Lihat cara belajar">
                    <svg class="ml-0.5 h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5l11 7-11 7z"/></svg>
                </a>
            </div>
            <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm animate-riseIn" style="animation-delay:.6s">
                @foreach (['Materi lengkap', 'Latihan interaktif', 'Dipandu Bu Nurul'] as $c)
                    <li class="flex items-center gap-2">
                        <svg class="h-5 w-5 text-primary-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd"/></svg>{{ $c }}
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Mockup ponsel + ikon mengambang --}}
        <div class="relative mx-auto w-full max-w-[420px] animate-pop" style="animation-delay:.3s">
            <div class="absolute left-0 top-6 grid h-14 w-14 animate-drift place-items-center rounded-full bg-white text-2xl font-bold text-primary-500 shadow-card" aria-hidden="true">A</div>
            <div class="absolute -right-2 top-16 grid h-14 w-14 animate-drift place-items-center rounded-full bg-white text-2xl font-bold text-ipa-500 shadow-card" style="animation-delay:-3s" aria-hidden="true">P</div>
            <div class="absolute -left-2 bottom-28 grid h-14 w-14 animate-drift place-items-center rounded-full bg-white text-2xl font-bold text-ips-500 shadow-card" style="animation-delay:-5s" aria-hidden="true">E</div>
            <div class="absolute -right-3 bottom-20 grid h-14 w-14 animate-drift place-items-center rounded-full bg-white text-2xl font-bold text-accent-400 shadow-card" style="animation-delay:-7s" aria-hidden="true">S</div>
            <div class="absolute left-1/2 -top-2 hidden h-12 w-12 -translate-x-24 animate-drift place-items-center rounded-full bg-white text-xl font-bold text-primary-500 shadow-card sm:grid" style="animation-delay:-2s" aria-hidden="true">O</div>

            <div class="mx-auto w-[270px] animate-float rounded-[2.4rem] border-[7px] border-ink-900 bg-white p-3 shadow-2xl">
                <div class="mx-auto mb-3 h-5 w-24 rounded-full bg-ink-900"></div>
                <div class="rounded-2xl bg-primary-500 px-4 py-3 text-white">
                    <p class="text-xs opacity-80">Selamat datang di PIPAS SPACE</p>
                    <p class="font-display text-base font-bold leading-snug">Pilih mapel yang ingin kamu pelajari!</p>
                </div>
                <div id="subjectPicker" class="mt-3 space-y-2" role="radiogroup" aria-label="Pilih mata pelajaran">
                    <button type="button" data-subject="ipa" role="radio" aria-checked="true" class="subject-opt flex w-full items-center gap-3 rounded-xl border border-ipa-500 bg-ipa-100 px-3 py-3 text-left transition">
                        <span class="grid h-7 w-7 place-items-center rounded-md bg-ipa-500 text-xs font-bold text-white">IPA</span><span class="flex-1 text-sm font-semibold text-ink-900">Ilmu Alam</span>
                        <span class="tick grid h-5 w-5 place-items-center rounded-full bg-ipa-500 text-white"><svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg></span>
                    </button>
                    <button type="button" data-subject="ips" role="radio" aria-checked="false" class="subject-opt flex w-full items-center gap-3 rounded-xl border border-line bg-white px-3 py-3 text-left transition">
                        <span class="grid h-7 w-7 place-items-center rounded-md bg-ips-500 text-xs font-bold text-white">IPS</span><span class="flex-1 text-sm font-semibold text-ink-900">Ilmu Sosial</span>
                        <span class="tick grid h-5 w-5 place-items-center rounded-full border border-line"></span>
                    </button>
                </div>
                <div class="mt-3 flex items-center gap-2 rounded-xl bg-primary-50 p-2.5">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-white text-sm font-bold text-primary-500">G</span>
                    <p class="text-xs leading-tight">Pengajar<br><strong class="text-ink-900">Bu Nurul</strong></p>
                </div>
                <a href="{{ route('register') }}" id="pickerCta" class="mt-3 block rounded-full bg-ipa-500 py-2.5 text-center text-sm font-semibold text-white transition-colors">Lanjut</a>
            </div>
        </div>
    </div>
</section>

{{-- ============ 3. STRIP ANGKA ============ --}}
<section class="relative z-10 -mt-20 px-4 sm:px-6" aria-label="Ringkasan PIPAS SPACE">
    <div class="reveal mx-auto grid max-w-[1120px] grid-cols-2 gap-6 rounded-3xl bg-white p-6 text-center shadow-card sm:p-8 lg:grid-cols-4">
        @foreach ([[2, 'Mata pelajaran'], [1, 'Guru pendamping'], [3, 'Jenis aktivitas belajar'], [24, 'Jam akses per hari']] as [$n, $l])
            <div>
                <p class="font-display text-3xl font-extrabold text-primary-500 sm:text-4xl"><span data-count="{{ $n }}">0</span></p>
                <p class="mt-1 text-xs sm:text-sm">{{ $l }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ============ 4. CARA KERJA ============ --}}
<section id="cara-kerja" class="py-16 sm:py-24">
    <div class="mx-auto max-w-[1120px] px-4 sm:px-6">
        <div class="reveal mx-auto max-w-xl text-center">
            <span class="pill">Cara Kerja</span>
            <h2 class="mt-4 font-display text-3xl font-bold text-ink-900 sm:text-[44px] sm:leading-tight">Cara belajar di <span class="text-primary-500">PIPAS SPACE</span></h2>
        </div>
        <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $steps = [
                    ['bg-primary-100', 'text-primary-500', '1', 'Daftar &amp; gabung kelas', 'Buat akun siswa lalu masukkan kode kelas dari Bu Nurul.', 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM19 8v6M16 11h6'],
                    ['bg-accent-100', 'text-accent-400', '2', 'Pelajari materi', 'Baca materi IPA dan IPS berupa file, tautan, atau teks.', 'M12 6.25v13M12 6.25C10.8 5.5 9.2 5 7.5 5S4.2 5.5 3 6.25v13C4.2 18.5 5.8 18 7.5 18s3.3.5 4.5 1.25m0-13C13.2 5.5 14.8 5 16.5 5c1.7 0 3.3.5 4.5 1.25v13c-1.2-.75-2.8-1.25-4.5-1.25s-3.3.5-4.5 1.25'],
                    ['bg-[#ECE9FF]', 'text-[#6C5CE7]', '3', 'Kerjakan tugas &amp; ulangan', 'Kumpulkan tugas sebelum tenggat dan ikuti ulangan online.', 'M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11'],
                    ['bg-[#FFE8EC]', 'text-[#E5484D]', '4', 'Lihat nilai', 'Pantau nilai dan catatan dari Bu Nurul kapan saja.', 'M12 15a6 6 0 100-12 6 6 0 000 12zM8.2 13.9L7 22l5-3 5 3-1.2-8.1'],
                ];
            @endphp
            @foreach ($steps as $i => [$bg, $tc, $no, $t, $d, $path])
                <div class="reveal card-soft {{ $bg }} group border-transparent text-center" style="--d: {{ $i * 0.1 }}s">
                    <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-white {{ $tc }} shadow-card transition duration-300 group-hover:rotate-6 group-hover:scale-110">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $path }}"/></svg>
                    </span>
                    <p class="mt-4 text-xs font-bold uppercase tracking-wider {{ $tc }}">Langkah {{ $no }}</p>
                    <h3 class="mt-1 font-display text-lg font-bold text-ink-900">{!! $t !!}</h3>
                    <p class="mt-2 text-sm">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============ 5. MATA PELAJARAN ============ --}}
<section id="mapel" class="bg-primary-50 py-16 sm:py-24">
    <div class="mx-auto max-w-[1120px] px-4 sm:px-6">
        <div class="reveal mx-auto max-w-xl text-center">
            <span class="pill">Mata Pelajaran</span>
            <h2 class="mt-4 font-display text-3xl font-bold text-ink-900 sm:text-[44px] sm:leading-tight">Pilih <span class="text-primary-500">petualangan</span> belajarmu</h2>
        </div>
        <div class="mt-12 grid gap-6 md:grid-cols-2">
            <article class="reveal card-soft group !bg-ipa-100 !border-transparent">
                <div class="flex items-center gap-4">
                    <span class="grid h-16 w-16 place-items-center rounded-2xl bg-white text-xl font-bold text-ipa-500 shadow-card transition duration-300 group-hover:rotate-6 group-hover:scale-110">IPA</span>
                    <div><h3 class="font-display text-2xl font-extrabold text-ipa-500">IPA</h3><p class="text-sm">Ilmu Pengetahuan Alam</p></div>
                </div>
                <p class="mt-5">Jelajahi alam, tubuh manusia, energi, dan alam semesta lewat materi yang runtut.</p>
                <ul class="mt-5 flex flex-wrap gap-2 text-sm">
                    @foreach (['Sel dan Jaringan', 'Energi', 'Tata Surya'] as $x)<li class="rounded-full bg-white px-3 py-1 font-medium text-ink-900">{{ $x }}</li>@endforeach
                </ul>
                <a href="{{ route('login') }}" class="mt-6 inline-flex items-center gap-2 font-semibold text-ipa-500">Masuk untuk belajar IPA <span aria-hidden="true">→</span></a>
            </article>
            <article class="reveal card-soft group !bg-ips-100 !border-transparent" style="--d:.1s">
                <div class="flex items-center gap-4">
                    <span class="grid h-16 w-16 place-items-center rounded-2xl bg-white text-xl font-bold text-ips-500 shadow-card transition duration-300 group-hover:-rotate-6 group-hover:scale-110">IPS</span>
                    <div><h3 class="font-display text-2xl font-extrabold text-ips-500">IPS</h3><p class="text-sm">Ilmu Pengetahuan Sosial</p></div>
                </div>
                <p class="mt-5">Pahami masyarakat, ekonomi, geografi, dan sejarah dengan cara yang dekat dengan kehidupan sehari-hari.</p>
                <ul class="mt-5 flex flex-wrap gap-2 text-sm">
                    @foreach (['Peta dan Wilayah', 'Interaksi Sosial', 'Kegiatan Ekonomi'] as $x)<li class="rounded-full bg-white px-3 py-1 font-medium text-ink-900">{{ $x }}</li>@endforeach
                </ul>
                <a href="{{ route('login') }}" class="mt-6 inline-flex items-center gap-2 font-semibold text-ips-500">Masuk untuk belajar IPS <span aria-hidden="true">→</span></a>
            </article>
        </div>
    </div>
</section>

{{-- Marquee topik --}}
<div class="overflow-hidden border-y border-line bg-white py-5" aria-hidden="true">
    <div class="flex w-max animate-marquee gap-10 font-display text-lg font-bold text-ink-400 hover:[animation-play-state:paused]">
        @for ($k = 0; $k < 2; $k++)
            @foreach (['E - Energi', 'G - Peta', 'T - Tumbuhan', 'E - Ekonomi', 'S - Tata Surya', 'I - Interaksi Sosial', 'S - Sel', 'H - Sejarah'] as $w)<span class="whitespace-nowrap">{{ $w }}</span>@endforeach
        @endfor
    </div>
</div>

{{-- ============ 6. FITUR UTAMA ============ --}}
<section id="fitur" class="py-16 sm:py-24">
    <div class="mx-auto max-w-[1120px] px-4 sm:px-6">
        <div class="reveal mx-auto max-w-xl text-center">
            <span class="pill">Fitur Utama</span>
            <h2 class="mt-4 font-display text-3xl font-bold text-ink-900 sm:text-[44px] sm:leading-tight">Inilah <span class="text-primary-500">alasan</span> kamu harus coba</h2>
        </div>
        <div class="mt-12 grid gap-6 md:grid-cols-3">
            @php
                $fitur = [
                    ['1', 'Materi terstruktur', 'Materi dibagikan per kelas dalam bentuk file, tautan, atau teks sehingga mudah dibuka kapan saja.'],
                    ['2', 'Tugas &amp; penilaian', 'Kumpulkan tugas, tenggat dicek otomatis, lalu terima nilai dan catatan dari Bu Nurul.'],
                    ['3', 'Ulangan online (CBT)', 'Ulangan dengan timer, penilaian pilihan ganda otomatis, dan pengawasan layar penuh.'],
                ];
            @endphp
            @foreach ($fitur as $i => [$ic, $t, $d])
                <div class="reveal card-soft group bg-gradient-to-b from-primary-50 to-white" style="--d: {{ $i * 0.1 }}s">
                    <div class="mb-5 grid h-36 place-items-center rounded-2xl bg-white shadow-inner">
                        <span class="animate-float grid h-16 w-16 place-items-center rounded-2xl bg-primary-500 text-2xl font-bold text-white" style="animation-delay: -{{ $i * 1.5 }}s" aria-hidden="true">{{ $ic }}</span>
                    </div>
                    <h3 class="text-center font-display text-lg font-bold text-primary-500">{!! $t !!}</h3>
                    <p class="mt-2 text-center text-sm">{{ $d }}</p>
                </div>
            @endforeach
        </div>

        {{-- Blok lebar: mockup ulangan --}}
        <div class="reveal mt-16 grid items-center gap-10 rounded-4xl bg-primary-50 p-6 sm:p-10 lg:grid-cols-2">
            <div class="mx-auto w-[260px] rounded-[2.2rem] border-[7px] border-ink-900 bg-white p-3 shadow-2xl">
                <div class="mx-auto mb-3 h-5 w-24 rounded-full bg-ink-900"></div>
                <div class="flex items-center justify-between text-xs font-semibold text-ink-900">
                    <span>Ulangan IPA</span>
                    <span class="rounded-full bg-accent-100 px-2.5 py-1">Waktu <span id="demoTimer">29:59</span></span>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-line"><div id="demoBar" class="h-full w-1/3 rounded-full bg-primary-500 transition-all duration-700"></div></div>
                <p class="mt-4 text-sm font-semibold text-ink-900">Energi matahari dimanfaatkan tumbuhan untuk...</p>
                <div id="demoOptions" class="mt-3 space-y-2 text-sm">
                    @foreach (['Fotosintesis', 'Respirasi', 'Evaporasi'] as $j => $o)
                        <button type="button" class="demo-opt block w-full rounded-xl border border-line px-3 py-2.5 text-left transition hover:border-primary-500">{{ chr(65 + $j) }}. {{ $o }}</button>
                    @endforeach
                </div>
                <p class="mt-3 text-center text-[11px] text-ink-400">Contoh tampilan, bukan soal asli</p>
            </div>
            <div>
                <h3 class="font-display text-2xl font-bold text-ink-900 sm:text-3xl">Ulangan online yang <span class="text-primary-500">adil</span> dan mudah</h3>
                <ul class="mt-6 space-y-4">
                    @foreach ([['Timer otomatis', 'Waktu berjalan di layar dan jawaban terkumpul saat waktu habis.'], ['Pengawasan layar penuh', 'Berpindah tab dicatat sehingga ulangan berjalan jujur.'], ['Nilai langsung', 'Soal pilihan ganda dinilai otomatis begitu dikumpulkan.']] as [$t, $d])
                        <li class="flex gap-3">
                            <span class="mt-1 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-primary-500 text-white"><svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg></span>
                            <div><p class="font-semibold text-ink-900">{{ $t }}</p><p class="text-sm">{{ $d }}</p></div>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('register') }}" class="btn-primary mt-8">Coba Sekarang</a>
            </div>
        </div>
    </div>
</section>

{{-- ============ 7. BU NURUL ============ --}}
<section id="bu-nurul" class="bg-accent-100/60 py-16 sm:py-24">
    <div class="mx-auto grid max-w-[1120px] items-center gap-12 px-4 sm:px-6 lg:grid-cols-2">
        <div class="reveal relative mx-auto w-full max-w-sm">
            <div class="absolute -left-6 -top-6 h-full w-full rounded-[44%_56%_52%_48%/48%_44%_56%_52%] bg-primary-100"></div>
            {{-- Ilustrasi sementara: ganti dengan foto asli Bu Nurul --}}
            <div class="relative grid aspect-square place-items-center overflow-hidden rounded-[44%_56%_52%_48%/48%_44%_56%_52%] bg-white shadow-card">
                <svg viewBox="0 0 200 200" class="h-[90%] w-[90%]" role="img" aria-label="Ilustrasi Bu Nurul">
                    <circle cx="100" cy="82" r="34" fill="#F5C9A6"/>
                    <path d="M64 80c0-26 16-40 36-40s36 14 36 40c-8-12-18-18-36-18s-28 6-36 18z" fill="#3A2A22"/>
                    <circle cx="88" cy="86" r="3.2" fill="#14213D"/><circle cx="112" cy="86" r="3.2" fill="#14213D"/>
                    <path d="M90 100q10 9 20 0" stroke="#14213D" stroke-width="3" fill="none" stroke-linecap="round"/>
                    <path d="M40 200c0-42 26-66 60-66s60 24 60 66z" fill="#2F80ED"/>
                    <path d="M84 138l16 18 16-18" fill="#fff"/>
                </svg>
            </div>
            <span class="absolute bottom-3 right-0 rounded-full bg-accent-400 px-4 py-1.5 text-xs font-bold text-ink-900 shadow-card">Guru IPA &amp; IPS</span>
        </div>
        <div class="reveal" style="--d:.15s">
            <span class="pill">Kenalan dulu, yuk</span>
            <h2 class="mt-4 font-display text-3xl font-bold text-ink-900 sm:text-[44px] sm:leading-tight">Halo, saya <span class="text-primary-500">Bu Nurul</span></h2>
            <p class="mt-5 text-base leading-relaxed">Saya mendampingi kalian belajar <strong class="text-ink-900">IPA</strong> dan <strong class="text-ink-900">IPS</strong> di PIPAS SPACE. Semua materi, tugas, dan ulangan disusun supaya belajar terasa jelas dan menyenangkan.</p>
            <p class="mt-3 text-xs text-ink-400">Teks perkenalan ini contoh, silakan disesuaikan oleh Bu Nurul.</p>
            <div class="mt-5 flex flex-wrap gap-2 text-sm font-semibold">
                <span class="rounded-full bg-ipa-100 px-4 py-1.5 text-ipa-500">IPA</span>
                <span class="rounded-full bg-ips-100 px-4 py-1.5 text-ips-500">IPS</span>
                <span class="rounded-full bg-primary-100 px-4 py-1.5 text-primary-500">Pendamping belajar</span>
            </div>
            <a href="{{ route('login') }}" class="btn-primary mt-8">Masuk ke Kelas Bu Nurul</a>
        </div>
    </div>
</section>

</main>

{{-- ============ 11. FOOTER ============ --}}
<footer id="kontak" class="border-t border-line bg-white pb-8 pt-14">
    <div class="mx-auto grid max-w-[1120px] gap-10 px-4 sm:px-6 md:grid-cols-4">
        <div class="md:col-span-1">
            <p class="font-display text-xl font-extrabold text-ink-900">Pipas<span class="text-primary-500">Space</span></p>
            <p class="mt-3 text-sm">Platform belajar IPA dan IPS bersama Bu Nurul. Materi, tugas, dan ulangan online dalam satu tempat.</p>
        </div>
        <div>
            <p class="font-display font-bold text-ink-900">Menu</p>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a class="hover:text-primary-500" href="#beranda">Beranda</a></li>
                <li><a class="hover:text-primary-500" href="#mapel">Mata Pelajaran</a></li>
                <li><a class="hover:text-primary-500" href="#bu-nurul">Bu Nurul</a></li>
            </ul>
        </div>
        <div>
            <p class="font-display font-bold text-ink-900">Mata Pelajaran</p>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a class="hover:text-ipa-500" href="{{ route('login') }}">IPA</a></li>
                <li><a class="hover:text-ips-500" href="{{ route('login') }}">IPS</a></li>
            </ul>
        </div>
        <div>
            <p class="font-display font-bold text-ink-900">Akun</p>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a class="hover:text-primary-500" href="{{ route('login') }}">Masuk</a></li>
                <li><a class="hover:text-primary-500" href="{{ route('register') }}">Daftar</a></li>
            </ul>
            <p class="mt-4 text-xs text-ink-400">Kontak resmi: isi email/WhatsApp sekolah di sini.</p>
        </div>
    </div>
    <p class="mx-auto mt-10 max-w-[1120px] border-t border-line px-4 pt-6 text-center text-xs text-ink-400 sm:px-6">&copy; {{ date('Y') }} PIPAS SPACE. Dibuat dengan HTML, CSS, JavaScript, dan Tailwind.</p>
</footer>

<button id="toTop" class="fixed bottom-6 right-6 z-40 hidden h-12 w-12 place-items-center rounded-full bg-primary-500 text-white shadow-btn transition hover:-translate-y-1" aria-label="Kembali ke atas">↑</button>

<script src="{{ asset('js/landing.js') }}" defer></script>
</body>
</html>
