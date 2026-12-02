@extends('layouts.app')

@section('title', 'Ulangan: ' . $ujian->title)

@section('content')
<div class="max-w-3xl mx-auto pb-20">
    <div id="examStart" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm space-y-4">
        <div>
            <span class="text-xs font-semibold text-emerald-700">{{ $rombel->name }} &bull; Ulangan Online</span>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $ujian->title }}</h1>
            <p class="mt-2 text-sm text-gray-600">Durasi pengerjaan: {{ $ujian->duration_minutes }} menit.</p>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 space-y-2">
            <p>Ulangan akan dimulai dalam mode layar penuh. Keluar dari tab atau layar penuh akan dicatat dan memicu alarm.</p>
            <p>Maksimal 3 pelanggaran diperbolehkan. Pada pelanggaran ke-4, jawaban dikumpulkan otomatis.</p>
            <p class="text-xs text-amber-800">Browser tidak selalu dapat mendeteksi atau memblokir tombol Windows, Alt+Tab, dan pintasan sistem lainnya.</p>
        </div>
        <button type="button" id="startExamButton"
                class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-700">
            Mulai Ulangan
        </button>
        <p id="startMessage" class="text-sm text-rose-700" role="alert"></p>
    </div>

    <div id="examContent" class="hidden space-y-6">
        <div class="sticky top-16 z-20 bg-white/95 backdrop-blur-md rounded-2xl border border-gray-200 p-4 shadow-md flex items-center justify-between">
            <div>
                <span class="text-xs text-gray-500 block">{{ $rombel->name }} &bull; Ulangan Online</span>
                <h1 class="text-lg font-bold text-gray-900 truncate max-w-xs sm:max-w-md">{{ $ujian->title }}</h1>
            </div>
            <div class="text-right">
                <span class="text-[10px] text-gray-500 uppercase font-semibold block tracking-wider">Sisa Waktu</span>
                <div id="examTimer" class="font-mono text-xl font-extrabold text-rose-600 bg-rose-50 px-3 py-1 rounded-xl border border-rose-200 inline-block">
                    --:--
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 space-y-1">
            <p>Jangan berpindah tab atau keluar dari layar penuh. Setiap pelanggaran yang terdeteksi akan membunyikan alarm.</p>
            <p>Beberapa pintasan keyboard dapat dicegah atau dicatat, tetapi browser tidak dapat mengendalikan semua pintasan sistem operasi.</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 text-sm shadow-sm" aria-live="polite">
            <p id="violationCounter" class="font-semibold text-gray-800">Pelanggaran: 0 dari 3</p>
            <p id="violationMessage" class="mt-1 text-xs text-gray-500">Belum ada pelanggaran terdeteksi.</p>
            <p id="audioNotice" class="mt-1 text-xs text-amber-700"></p>
        </div>

        <form id="ujianForm" method="POST" action="{{ route('siswa.ujian.kumpul', $ujian->id) }}" class="space-y-6">
            @csrf
            <input type="hidden" name="violations_count" id="violationsCount" value="0">

            @foreach ($soal as $index => $item)
                <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-4">
                    <div class="flex items-start justify-between">
                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-xs">
                            {{ $index + 1 }}
                        </span>
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-medium {{ $item->type === 'mc' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ $item->type === 'mc' ? 'Pilihan Ganda' : 'Esai' }}
                        </span>
                    </div>

                    <div class="text-sm font-medium text-gray-900 whitespace-pre-line leading-relaxed">
                        {{ $item->question }}
                    </div>

                    @if ($item->type === 'mc' && !empty($item->options))
                        <div class="space-y-2 pt-2">
                            @foreach ($item->options as $optIndex => $opt)
                                <label class="flex items-center space-x-3 p-3 rounded-xl border border-gray-200 hover:border-emerald-400 hover:bg-emerald-50/30 cursor-pointer transition">
                                    <input type="radio" name="answers[{{ $item->id }}]" value="{{ $opt }}"
                                           class="w-4 h-4 text-emerald-600 focus:ring-emerald-500 border-gray-300">
                                    <span class="text-sm text-gray-800">{{ $opt }}</span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="pt-2">
                            <textarea name="answers[{{ $item->id }}]" rows="4" placeholder="Tuliskan jawaban esai Anda secara lengkap di sini..."
                                      class="w-full p-3 text-sm rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"></textarea>
                        </div>
                    @endif
                </div>
            @endforeach

            <div class="pt-4">
                <button type="submit" id="btnSubmitUjian" onclick="return confirm('Apakah Anda yakin ingin menyelesaikan dan mengumpulkan ulangan ini? Jawaban tidak dapat diubah setelah dikirim!')"
                        class="w-full py-3.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base transition shadow-md">
                    Selesai & Kumpulkan Jawaban
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
var durationMinutes = {{ $ujian->duration_minutes }};
var totalSeconds = durationMinutes * 60;
var timerEl = document.getElementById('examTimer');
var formEl = document.getElementById('ujianForm');
var violationsEl = document.getElementById('violationsCount');
var startScreenEl = document.getElementById('examStart');
var examContentEl = document.getElementById('examContent');
var startButtonEl = document.getElementById('startExamButton');
var startMessageEl = document.getElementById('startMessage');
var violationCounterEl = document.getElementById('violationCounter');
var violationMessageEl = document.getElementById('violationMessage');
var audioNoticeEl = document.getElementById('audioNotice');
var violations = 0;
var maxAllowedViolations = 3;
var lastViolationAt = 0;
var isSubmitted = false;
var isStarted = false;
var timerInterval = null;
var alarmAudioContext = null;

startButtonEl.addEventListener('click', startExam);

async function startExam() {
    startButtonEl.disabled = true;
    startMessageEl.textContent = '';
    var audioActivation = enableAlarmAudio();

    if (!document.documentElement.requestFullscreen) {
        startMessageEl.textContent = 'Browser ini tidak mendukung mode layar penuh. Gunakan browser terbaru untuk memulai ulangan.';
        startButtonEl.disabled = false;
        return;
    }

    try {
        await document.documentElement.requestFullscreen();
    } catch (error) {
        startMessageEl.textContent = 'Mode layar penuh belum aktif. Izinkan layar penuh lalu tekan Mulai Ulangan kembali.';
        startButtonEl.disabled = false;
        return;
    }

    await audioActivation;
    isStarted = true;
    startScreenEl.classList.add('hidden');
    examContentEl.classList.remove('hidden');
    updateTimer();
    timerInterval = setInterval(updateTimer, 1000);
}

async function enableAlarmAudio() {
    var AudioContextClass = window.AudioContext || window.webkitAudioContext;

    if (!AudioContextClass) {
        audioNoticeEl.textContent = 'Audio alarm tidak didukung browser ini.';
        return;
    }

    try {
        if (!alarmAudioContext) {
            alarmAudioContext = new AudioContextClass();
        }
        await alarmAudioContext.resume();
        if (alarmAudioContext.state !== 'running') {
            audioNoticeEl.textContent = 'Audio belum aktif. Periksa izin dan volume browser.';
        }
    } catch (error) {
        audioNoticeEl.textContent = 'Audio alarm tidak dapat diaktifkan. Periksa izin dan volume browser.';
    }
}

function playAlarm() {
    if (!alarmAudioContext || alarmAudioContext.state !== 'running') {
        return;
    }

    var oscillator = alarmAudioContext.createOscillator();
    var gain = alarmAudioContext.createGain();
    oscillator.type = 'square';
    oscillator.frequency.value = 880;
    gain.gain.setValueAtTime(0.08, alarmAudioContext.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, alarmAudioContext.currentTime + 0.35);
    oscillator.connect(gain);
    gain.connect(alarmAudioContext.destination);
    oscillator.start();
    oscillator.stop(alarmAudioContext.currentTime + 0.35);
}

function recordViolation(reason) {
    var nowMilliseconds = Date.now();
    if (!isStarted || isSubmitted || nowMilliseconds - lastViolationAt < 500) {
        return;
    }

    lastViolationAt = nowMilliseconds;
    violations++;
    violationsEl.value = violations;
    violationCounterEl.textContent = 'Pelanggaran: ' + violations + ' dari ' + maxAllowedViolations;
    violationMessageEl.textContent = 'Terdeteksi: ' + reason + '.';
    playAlarm();

    if (violations > maxAllowedViolations) {
        violationMessageEl.textContent = 'Batas 3 pelanggaran terlewati. Jawaban dikumpulkan otomatis.';
        submitAutomatically();
    }
}

function submitAutomatically() {
    if (isSubmitted) {
        return;
    }

    isSubmitted = true;
    if (timerInterval) {
        clearInterval(timerInterval);
    }

    if (typeof formEl.requestSubmit === 'function') {
        formEl.requestSubmit();
    } else {
        formEl.submit();
    }
}

function updateTimer() {
    if (totalSeconds <= 0) {
        timerEl.textContent = "00:00";
        if (!isSubmitted) {
            violationMessageEl.textContent = 'Waktu ulangan habis. Jawaban dikumpulkan otomatis.';
            submitAutomatically();
        }
        return;
    }

    var mins = Math.floor(totalSeconds / 60);
    var secs = totalSeconds % 60;
    timerEl.textContent = (mins < 10 ? '0' : '') + mins + ':' + (secs < 10 ? '0' : '') + secs;
    totalSeconds--;
}

document.addEventListener('visibilitychange', function() {
    if (document.hidden && !isSubmitted) {
        recordViolation('berpindah tab atau aplikasi');
    }
});

window.addEventListener('blur', function() {
    recordViolation('jendela ulangan kehilangan fokus');
});

document.addEventListener('fullscreenchange', function() {
    if (isStarted && !document.fullscreenElement) {
        recordViolation('keluar dari layar penuh');
    }
});

window.addEventListener('keydown', function(event) {
    var key = String(event.key || '').toLowerCase();
    var code = String(event.code || '').toLowerCase();
    var systemKey = key === 'meta' || key === 'os' || code === 'metaleft' || code === 'metaright';
    var browserShortcut = event.altKey && ['tab', 'f4'].includes(key)
        || event.altKey && key === ' '
        || (event.ctrlKey || event.metaKey) && ['tab', 'w', 't', 'n', 'r', 's', 'p', 'u'].includes(key)
        || (event.ctrlKey || event.metaKey) && event.shiftKey && ['i', 'j', 'c'].includes(key)
        || event.ctrlKey && event.shiftKey && key === 'escape'
        || key === 'f5'
        || key === 'f11'
        || key === 'f12'
        || key === 'escape' && Boolean(document.fullscreenElement);

    if (systemKey || browserShortcut) {
        event.preventDefault();
        recordViolation('pintasan keyboard atau tombol sistem');
    }
});

formEl.addEventListener('submit', function() {
    isSubmitted = true;
    if (timerInterval) {
        clearInterval(timerInterval);
    }
});
</script>
@endpush
