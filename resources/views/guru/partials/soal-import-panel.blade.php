<div class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-4 space-y-4" id="importSoalPanel">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h3 class="text-sm font-bold text-indigo-950 flex items-center space-x-1.5">
                <span aria-hidden="true">&#8595;</span>
                <span>Import Soal Otomatis</span>
            </h3>
            <p class="text-xs text-indigo-800/80 mt-0.5">
                Muat soal langsung dari file PDF, Spreadsheet (.xlsx / .csv / .ods), atau tautan Google Form.
            </p>
        </div>
        <a href="{{ route('guru.soal.template') }}"
           class="inline-flex items-center space-x-1.5 text-xs font-semibold text-indigo-700 bg-white hover:bg-indigo-100 border border-indigo-200 px-3 py-1.5 rounded-lg transition self-start sm:self-center">
            <span aria-hidden="true">&#8595;</span>
            <span>Unduh Template Excel (.xlsx)</span>
        </a>
    </div>

    <!-- Source Tabs -->
    <div class="flex flex-wrap gap-2" role="tablist">
        <button type="button" onclick="switchImportSource('pdf')" id="importTab-pdf"
                class="import-tab px-3 py-1.5 rounded-xl text-xs font-semibold border transition bg-indigo-600 text-white border-indigo-600">
            Dari PDF
        </button>
        <button type="button" onclick="switchImportSource('spreadsheet')" id="importTab-spreadsheet"
                class="import-tab px-3 py-1.5 rounded-xl text-xs font-semibold border transition bg-white text-gray-700 border-gray-300 hover:bg-gray-50">
            Dari Spreadsheet
        </button>
        <button type="button" onclick="switchImportSource('gform')" id="importTab-gform"
                class="import-tab px-3 py-1.5 rounded-xl text-xs font-semibold border transition bg-white text-gray-700 border-gray-300 hover:bg-gray-50">
            Dari Google Form
        </button>
    </div>

    <!-- PDF Source -->
    <div id="importPane-pdf" class="import-pane space-y-2">
        <label class="block text-xs font-semibold text-gray-700">Pilih File PDF Soal (.pdf)</label>
        <input type="file" id="importPdfFile" accept=".pdf,application/pdf"
               class="w-full text-xs text-gray-600 bg-white rounded-xl border border-gray-300 p-2 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
        <p class="text-[11px] text-gray-500">
            Format PDF teks bernomor: <code class="bg-white px-1 rounded border">1. Pertanyaan...</code> diikuti opsi <code class="bg-white px-1 rounded border">A. ...</code>, <code class="bg-white px-1 rounded border">B. ...</code>, dan opsional <code class="bg-white px-1 rounded border">Kunci: A</code>.
        </p>
    </div>

    <!-- Spreadsheet Source -->
    <div id="importPane-spreadsheet" class="import-pane hidden space-y-2">
        <label class="block text-xs font-semibold text-gray-700">Pilih File Spreadsheet (.xlsx, .csv, .tsv, .ods)</label>
        <input type="file" id="importSpreadsheetFile" accept=".xlsx,.csv,.tsv,.ods,.txt"
               class="w-full text-xs text-gray-600 bg-white rounded-xl border border-gray-300 p-2 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
        <p class="text-[11px] text-gray-500">
            Kolom yang dikenali: <code class="bg-white px-1 rounded border">Pertanyaan</code>, <code class="bg-white px-1 rounded border">Tipe</code> (mc/essay), <code class="bg-white px-1 rounded border">Opsi A</code> - <code class="bg-white px-1 rounded border">Opsi E</code>, <code class="bg-white px-1 rounded border">Kunci Jawaban</code>.
        </p>
    </div>

    <!-- Google Form Source -->
    <div id="importPane-gform" class="import-pane hidden space-y-2">
        <label class="block text-xs font-semibold text-gray-700">Tautan / URL Google Form</label>
        <input type="url" id="importGformUrl" placeholder="https://docs.google.com/forms/d/e/.../viewform atau https://forms.gle/..."
               class="w-full px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
        <p class="text-[11px] text-gray-500">
            Pastikan Google Form dapat diakses publik tanpa login Google. Kunci jawaban dapat dipilih setelah soal dimuat ke daftar.
        </p>
    </div>

    <!-- Feedback & Action -->
    <div id="importFeedback" class="hidden rounded-xl p-3 text-xs"></div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1">
        <label class="inline-flex items-center space-x-2 text-xs text-gray-600 cursor-pointer">
            <input type="checkbox" id="importReplaceEmpty" checked class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
            <span>Ganti baris soal yang masih kosong</span>
        </label>
        <button type="button" id="btnImportSoal" onclick="executeImportSoal()"
                class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white font-semibold text-xs px-4 py-2 rounded-xl transition shadow-sm">
            Import ke Daftar Soal
        </button>
    </div>
</div>
