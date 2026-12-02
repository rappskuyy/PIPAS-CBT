<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\GuruController;
use App\Http\Controllers\Web\SiswaController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Root: pengguna login diarahkan ke dashboard, tamu melihat landing page
Route::get('/', function () {
    if (Auth::check()) {
        return redirect(Auth::user()->role === 'guru' ? '/guru' : '/siswa');
    }

    return view('landing');
})->name('home');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Khusus GURU
    Route::middleware('role:guru')->prefix('guru')->name('guru.')->group(function () {
        Route::get('/', [GuruController::class, 'dashboard'])->name('dashboard');
        Route::post('/rombel', [GuruController::class, 'storeRombel'])->name('rombel.store');
        Route::get('/rombel/{rombel}', [GuruController::class, 'showRombel'])->name('rombel.show');

        // Materi
        Route::post('/rombel/{rombel}/materi', [GuruController::class, 'storeMateri'])->name('materi.store');
        Route::delete('/materi/{material}', [GuruController::class, 'destroyMateri'])->name('materi.destroy');

        // Tugas
        Route::post('/rombel/{rombel}/tugas', [GuruController::class, 'storeTugas'])->name('tugas.store');
        Route::get('/tugas/{assignment}', [GuruController::class, 'showTugas'])->name('tugas.show');
        Route::put('/pengumpulan/{submission}/nilai', [GuruController::class, 'nilaiSubmission'])->name('submission.nilai');

        // CBT / Ujian
        Route::post('/rombel/{rombel}/ujian', [GuruController::class, 'storeUjian'])->name('ujian.store');
        Route::get('/ujian/{ujian}', [GuruController::class, 'showUjian'])->name('ujian.show');
        Route::post('/ujian/{ujian}/soal', [GuruController::class, 'storeSoalUjian'])->name('ujian.soal.store');
        Route::delete('/soal/{soal}', [GuruController::class, 'destroySoal'])->name('soal.destroy');
        Route::post('/soal/import-preview', [GuruController::class, 'previewImportSoal'])->name('soal.import-preview');
        Route::get('/soal/template-spreadsheet', [GuruController::class, 'downloadSoalTemplate'])->name('soal.template');

        // Rekap Nilai CSV
        Route::get('/rombel/{rombel}/export-nilai', [GuruController::class, 'exportNilai'])->name('rombel.export-nilai');
    });

    // Khusus SISWA
    Route::middleware('role:siswa')->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/', [SiswaController::class, 'dashboard'])->name('dashboard');
        Route::post('/rombel/gabung', [SiswaController::class, 'gabungRombel'])->name('rombel.gabung');
        Route::get('/rombel/{rombel}', [SiswaController::class, 'showRombel'])->name('rombel.show');

        // Tugas
        Route::get('/tugas/{assignment}', [SiswaController::class, 'showTugas'])->name('tugas.show');
        Route::post('/tugas/{assignment}/kumpul', [SiswaController::class, 'kumpulTugas'])->name('tugas.kumpul');

        // CBT / Ujian
        Route::get('/ujian/{ujian}/kerjakan', [SiswaController::class, 'kerjakanUjian'])->name('ujian.kerjakan');
        Route::post('/ujian/{ujian}/kumpul', [SiswaController::class, 'kumpulUjian'])->name('ujian.kumpul');
    });
});
