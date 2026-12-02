@extends('layouts.app')

@section('title', 'CBT: ' . $ujian->title)

@section('content')
<div class="max-w-3xl mx-auto space-y-6 pb-20">
    <!-- Sticky Exam Header with Timer -->
    <div class="sticky top-16 z-20 bg-white/95 backdrop-blur-md rounded-2xl border border-gray-200 p-4 shadow-md flex items-center justify-between">
        <div>
            <span class="text-xs text-gray-500 block">{{ $rombel->name }} &bull; CBT Online</span>
            <h1 class="text-lg font-bold text-gray-900 truncate max-w-xs sm:max-w-md">{{ $ujian->title }}</h1>
        </div>
        <div class="text-right">
            <span class="text-[10px] text-gray-500 uppercase font-semibold block tracking-wider">Sisa Waktu</span>
            <div id="cbtTimer" class="font-mono text-xl font-extrabold text-rose-600 bg-rose-50 px-3 py-1 rounded-xl border border-rose-200 inline-block">
                --:--
            </div>
        </div>
    </div>

    <!-- Exam Warning Banner -->
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-xs text-amber-800 flex items-center space-x-2">
        <span aria-hidden="true">!</span>
        <span>Perhatian: Jangan berpindah tab atau meminimalkan browser saat ujian sedang berlangsung! Sistem mencatat perpindahan jendela.</span>
    </div>

    <!-- Exam Form -->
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

                <!-- Multiple Choice Options -->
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
                    <!-- Essay Input -->
                    <div class="pt-2">
                        <textarea name="answers[{{ $item->id }}]" rows="4" placeholder="Tuliskan jawaban esai Anda secara lengkap di sini..."
                                  class="w-full p-3 text-sm rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"></textarea>
                    </div>
                @endif
            </div>
        @endforeach

        <div class="pt-4">
            <button type="submit" id="btnSubmitUjian" onclick="return confirm('Apakah Anda yakin ingin menyelesaikan dan mengumpulkan ujian ini? Jawaban tidak dapat diubah setelah dikirim!')"
                    class="w-full py-3.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base transition shadow-md">
                Selesai & Kumpulkan Jawaban Ujian
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
// Timer Countdown
var durationMinutes = {{ $ujian->duration_minutes }};
var totalSeconds = durationMinutes * 60;
var timerEl = document.getElementById('cbtTimer');
var formEl = document.getElementById('ujianForm');
var violationsEl = document.getElementById('violationsCount');
var violations = 0;
var isSubmitted = false;

function updateTimer() {
    if (totalSeconds <= 0) {
        timerEl.textContent = "00:00";
        if (!isSubmitted) {
            isSubmitted = true;
            alert("Waktu ujian telah habis! Jawaban Anda akan otomatis dikirimkan.");
            formEl.submit();
        }
        return;
    }

    var mins = Math.floor(totalSeconds / 60);
    var secs = totalSeconds % 60;
    timerEl.textContent = (mins < 10 ? '0' : '') + mins + ':' + (secs < 10 ? '0' : '') + secs;
    totalSeconds--;
}

updateTimer();
var timerInterval = setInterval(updateTimer, 1000);

// Anti-cheat tab visibility switch counter
document.addEventListener('visibilitychange', function() {
    if (document.hidden && !isSubmitted) {
        violations++;
        violationsEl.value = violations;
        console.warn('Peringatan: Berpindah tab terdeteksi (' + violations + ' kali)');
    }
});

formEl.addEventListener('submit', function() {
    isSubmitted = true;
    clearInterval(timerInterval);
});
</script>
@endpush
