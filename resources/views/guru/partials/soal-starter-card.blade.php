<div class="soal-item border border-gray-200 rounded-xl p-4 bg-gray-50 space-y-3" data-index="0">
    <div class="flex items-center justify-between">
        <span class="text-xs font-bold text-gray-700 soal-number">Soal 1</span>
        <div class="flex items-center space-x-2">
            <select name="questions[0][type]" onchange="toggleSoalType(this)" class="text-xs border rounded-lg px-2 py-1 bg-white">
                <option value="mc">Pilihan Ganda</option>
                <option value="essay">Esai</option>
            </select>
            <button type="button" onclick="removeSoal(this)" class="text-rose-600 hover:text-rose-800 text-xs font-semibold px-2 py-1">
                Hapus
            </button>
        </div>
    </div>
    <textarea name="questions[0][question]" required rows="2" placeholder="Tuliskan teks pertanyaan di sini..."
              class="w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white"></textarea>

    <div class="mc-options space-y-2">
        <div class="flex items-center justify-between">
            <p class="text-[11px] text-gray-500">Pilihan Jawaban:</p>
            <button type="button" onclick="addOptionField(this, 0)" class="text-[11px] font-semibold text-indigo-600 hover:underline">
                + Tambah Opsi
            </button>
        </div>
        <div class="mc-options-grid grid grid-cols-1 sm:grid-cols-2 gap-2">
            <input type="text" name="questions[0][options][]" placeholder="Pilihan A" class="mc-option-input text-xs px-3 py-2 rounded-lg border border-gray-300 bg-white">
            <input type="text" name="questions[0][options][]" placeholder="Pilihan B" class="mc-option-input text-xs px-3 py-2 rounded-lg border border-gray-300 bg-white">
            <input type="text" name="questions[0][options][]" placeholder="Pilihan C" class="mc-option-input text-xs px-3 py-2 rounded-lg border border-gray-300 bg-white">
            <input type="text" name="questions[0][options][]" placeholder="Pilihan D" class="mc-option-input text-xs px-3 py-2 rounded-lg border border-gray-300 bg-white">
        </div>
        <div class="space-y-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="block text-[11px] font-semibold text-emerald-700">Kunci Jawaban Benar (pilih cepat atau ketik sama persis):</label>
                <div class="mc-key-picker flex items-center space-x-1">
                    <button type="button" onclick="pickCorrectOption(this, 0)" class="px-2 py-0.5 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[11px] font-bold transition">A</button>
                    <button type="button" onclick="pickCorrectOption(this, 1)" class="px-2 py-0.5 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[11px] font-bold transition">B</button>
                    <button type="button" onclick="pickCorrectOption(this, 2)" class="px-2 py-0.5 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[11px] font-bold transition">C</button>
                    <button type="button" onclick="pickCorrectOption(this, 3)" class="px-2 py-0.5 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[11px] font-bold transition">D</button>
                </div>
            </div>
            <input type="text" name="questions[0][correct_answer]" placeholder="Salin atau pilih huruf opsi jawaban yang benar di atas"
                   class="mc-correct-input text-xs px-3 py-2 rounded-lg border border-emerald-300 bg-emerald-50/50 w-full">
        </div>
    </div>
</div>
