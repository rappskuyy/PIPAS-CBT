<script>
var soalCount = document.querySelectorAll('#soalList .soal-item').length || 0;
var activeImportSource = 'pdf';

function toggleSoalType(select) {
    var parent = select.closest('.soal-item');
    var mcDiv = parent.querySelector('.mc-options');
    if (mcDiv) {
        if (select.value === 'mc') {
            mcDiv.classList.remove('hidden');
        } else {
            mcDiv.classList.add('hidden');
        }
    }
}

function renumberSoal() {
    var items = document.querySelectorAll('#soalList .soal-item');
    items.forEach(function (item, i) {
        var label = item.querySelector('.soal-number');
        if (label) {
            label.textContent = 'Soal ' + (i + 1);
        }
    });
}

function removeSoal(button) {
    var item = button.closest('.soal-item');
    if (item) {
        item.remove();
        renumberSoal();
    }
}

function pickCorrectOption(button, optionIndex) {
    var item = button.closest('.soal-item');
    if (!item) return;
    var optionInputs = item.querySelectorAll('.mc-option-input');
    var answerInput = item.querySelector('.mc-correct-input');
    if (optionInputs[optionIndex] && answerInput) {
        answerInput.value = optionInputs[optionIndex].value.trim();
    }
}

function addOptionField(button, idx) {
    var item = button.closest('.soal-item');
    var grid = item.querySelector('.mc-options-grid');
    var picker = item.querySelector('.mc-key-picker');
    var count = grid.querySelectorAll('.mc-option-input').length;
    var letter = String.fromCharCode(65 + count);

    var input = document.createElement('input');
    input.type = 'text';
    input.name = 'questions[' + idx + '][options][]';
    input.placeholder = 'Pilihan ' + letter;
    input.className = 'mc-option-input text-xs px-3 py-2 rounded-lg border border-gray-300 bg-white';
    grid.appendChild(input);

    if (picker) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = letter;
        btn.className = 'px-2 py-0.5 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[11px] font-bold transition';
        btn.onclick = function () { pickCorrectOption(btn, count); };
        picker.appendChild(btn);
    }
}

function tambahSoal(preset) {
    var container = document.getElementById('soalList');
    var idx = soalCount++;
    var type = (preset && preset.type === 'essay') ? 'essay' : 'mc';
    var options = (preset && Array.isArray(preset.options) && preset.options.length > 0)
        ? preset.options
        : ['', '', '', ''];

    while (type === 'mc' && options.length < 4) {
        options.push('');
    }

    var card = document.createElement('div');
    card.className = 'soal-item border border-gray-200 rounded-xl p-4 bg-gray-50 space-y-3';
    card.dataset.index = String(idx);

    var header = document.createElement('div');
    header.className = 'flex items-center justify-between';

    var numSpan = document.createElement('span');
    numSpan.className = 'text-xs font-bold text-gray-700 soal-number';
    numSpan.textContent = 'Soal ' + (document.querySelectorAll('#soalList .soal-item').length + 1);

    var controls = document.createElement('div');
    controls.className = 'flex items-center space-x-2';

    var typeSelect = document.createElement('select');
    typeSelect.name = 'questions[' + idx + '][type]';
    typeSelect.className = 'text-xs border rounded-lg px-2 py-1 bg-white';
    typeSelect.innerHTML = '<option value="mc">Pilihan Ganda</option><option value="essay">Esai</option>';
    typeSelect.value = type;
    typeSelect.onchange = function () { toggleSoalType(typeSelect); };

    var delBtn = document.createElement('button');
    delBtn.type = 'button';
    delBtn.className = 'text-rose-600 hover:text-rose-800 text-xs font-semibold px-2 py-1';
    delBtn.textContent = 'Hapus';
    delBtn.onclick = function () { removeSoal(delBtn); };

    controls.appendChild(typeSelect);
    controls.appendChild(delBtn);
    header.appendChild(numSpan);
    header.appendChild(controls);

    var textarea = document.createElement('textarea');
    textarea.name = 'questions[' + idx + '][question]';
    textarea.required = true;
    textarea.rows = 2;
    textarea.placeholder = 'Tuliskan teks pertanyaan di sini...';
    textarea.className = 'w-full px-3 py-2 rounded-lg border border-gray-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white';
    textarea.value = preset && preset.question ? preset.question : '';

    var mcDiv = document.createElement('div');
    mcDiv.className = 'mc-options space-y-2' + (type === 'essay' ? ' hidden' : '');

    var optHeader = document.createElement('div');
    optHeader.className = 'flex items-center justify-between';
    var optLabel = document.createElement('p');
    optLabel.className = 'text-[11px] text-gray-500';
    optLabel.textContent = 'Pilihan Jawaban:';
    var addOptBtn = document.createElement('button');
    addOptBtn.type = 'button';
    addOptBtn.className = 'text-[11px] font-semibold text-indigo-600 hover:underline';
    addOptBtn.textContent = '+ Tambah Opsi';
    addOptBtn.onclick = function () { addOptionField(addOptBtn, idx); };
    optHeader.appendChild(optLabel);
    optHeader.appendChild(addOptBtn);

    var grid = document.createElement('div');
    grid.className = 'mc-options-grid grid grid-cols-1 sm:grid-cols-2 gap-2';

    var pickerWrap = document.createElement('div');
    pickerWrap.className = 'space-y-1';

    var pickerTop = document.createElement('div');
    pickerTop.className = 'flex flex-wrap items-center justify-between gap-2';

    var keyLabel = document.createElement('label');
    keyLabel.className = 'block text-[11px] font-semibold text-emerald-700';
    keyLabel.textContent = 'Kunci Jawaban Benar (pilih cepat atau ketik sama persis):';

    var picker = document.createElement('div');
    picker.className = 'mc-key-picker flex items-center space-x-1';

    options.forEach(function (optVal, optIdx) {
        var letter = String.fromCharCode(65 + optIdx);
        var optInput = document.createElement('input');
        optInput.type = 'text';
        optInput.name = 'questions[' + idx + '][options][]';
        optInput.placeholder = 'Pilihan ' + letter;
        optInput.className = 'mc-option-input text-xs px-3 py-2 rounded-lg border border-gray-300 bg-white';
        optInput.value = optVal || '';
        grid.appendChild(optInput);

        var pickBtn = document.createElement('button');
        pickBtn.type = 'button';
        pickBtn.className = 'px-2 py-0.5 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[11px] font-bold transition';
        pickBtn.textContent = letter;
        pickBtn.onclick = function () { pickCorrectOption(pickBtn, optIdx); };
        picker.appendChild(pickBtn);
    });

    var answerInput = document.createElement('input');
    answerInput.type = 'text';
    answerInput.name = 'questions[' + idx + '][correct_answer]';
    answerInput.placeholder = 'Salin atau pilih huruf opsi jawaban yang benar di atas';
    answerInput.className = 'mc-correct-input text-xs px-3 py-2 rounded-lg border border-emerald-300 bg-emerald-50/50 w-full';
    answerInput.value = (type === 'mc' && preset && preset.correct_answer) ? preset.correct_answer : '';

    pickerTop.appendChild(keyLabel);
    pickerTop.appendChild(picker);
    pickerWrap.appendChild(pickerTop);
    pickerWrap.appendChild(answerInput);

    mcDiv.appendChild(optHeader);
    mcDiv.appendChild(grid);
    mcDiv.appendChild(pickerWrap);

    card.appendChild(header);
    card.appendChild(textarea);
    card.appendChild(mcDiv);

    container.appendChild(card);
    renumberSoal();
}

function switchImportSource(source) {
    activeImportSource = source;
    ['pdf', 'spreadsheet', 'gform'].forEach(function (name) {
        var tab = document.getElementById('importTab-' + name);
        var pane = document.getElementById('importPane-' + name);
        if (!tab || !pane) return;

        if (name === source) {
            tab.classList.remove('bg-white', 'text-gray-700', 'border-gray-300', 'hover:bg-gray-50');
            tab.classList.add('bg-indigo-600', 'text-white', 'border-indigo-600');
            pane.classList.remove('hidden');
        } else {
            tab.classList.add('bg-white', 'text-gray-700', 'border-gray-300', 'hover:bg-gray-50');
            tab.classList.remove('bg-indigo-600', 'text-white', 'border-indigo-600');
            pane.classList.add('hidden');
        }
    });
    hideImportFeedback();
}

function showImportFeedback(type, lines) {
    var box = document.getElementById('importFeedback');
    if (!box) return;
    box.className = 'rounded-xl p-3 text-xs border ';
    if (type === 'error') {
        box.className += 'bg-rose-50 border-rose-200 text-rose-800';
    } else if (type === 'warning') {
        box.className += 'bg-amber-50 border-amber-200 text-amber-800';
    } else {
        box.className += 'bg-emerald-50 border-emerald-200 text-emerald-800';
    }
    box.innerHTML = '';
    lines.forEach(function (text) {
        var p = document.createElement('p');
        p.textContent = text;
        box.appendChild(p);
    });
    box.classList.remove('hidden');
}

function hideImportFeedback() {
    var box = document.getElementById('importFeedback');
    if (box) {
        box.classList.add('hidden');
    }
}

function removeEmptySoalCards() {
    var items = document.querySelectorAll('#soalList .soal-item');
    items.forEach(function (item) {
        var qTextarea = item.querySelector('textarea');
        var hasQuestion = qTextarea && qTextarea.value.trim() !== '';
        var hasOption = false;
        item.querySelectorAll('.mc-option-input').forEach(function (inp) {
            if (inp.value.trim() !== '') {
                hasOption = true;
            }
        });
        if (!hasQuestion && !hasOption) {
            item.remove();
        }
    });
}

async function executeImportSoal() {
    var btn = document.getElementById('btnImportSoal');
    var formData = new FormData();
    formData.append('source', activeImportSource);

    if (activeImportSource === 'pdf') {
        var pdfInput = document.getElementById('importPdfFile');
        if (!pdfInput || !pdfInput.files || pdfInput.files.length === 0) {
            showImportFeedback('error', ['Silakan pilih file PDF terlebih dahulu.']);
            return;
        }
        formData.append('file', pdfInput.files[0]);
    } else if (activeImportSource === 'spreadsheet') {
        var sheetInput = document.getElementById('importSpreadsheetFile');
        if (!sheetInput || !sheetInput.files || sheetInput.files.length === 0) {
            showImportFeedback('error', ['Silakan pilih file spreadsheet (.xlsx, .csv, atau .ods) terlebih dahulu.']);
            return;
        }
        formData.append('file', sheetInput.files[0]);
    } else if (activeImportSource === 'gform') {
        var urlInput = document.getElementById('importGformUrl');
        var gformUrl = urlInput ? urlInput.value.trim() : '';
        if (!gformUrl) {
            showImportFeedback('error', ['Silakan masukkan tautan Google Form terlebih dahulu.']);
            return;
        }
        formData.append('gform_url', gformUrl);
    }

    hideImportFeedback();
    var originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Memproses impor...';

    try {
        var response = await fetch('{{ route('guru.soal.import-preview') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        });

        var payload = await response.json();
        if (!response.ok) {
            showImportFeedback('error', [payload.message || 'Gagal mengimpor soal. Periksa kembali format sumber Anda.']);
            return;
        }

        var replaceEmpty = document.getElementById('importReplaceEmpty');
        if (replaceEmpty && replaceEmpty.checked) {
            removeEmptySoalCards();
        }

        var questions = Array.isArray(payload.questions) ? payload.questions : [];
        questions.forEach(function (q) {
            tambahSoal(q);
        });

        var titleInput = document.querySelector('#ulanganForm input[name="title"]');
        if (titleInput && titleInput.value.trim() === '' && payload.title) {
            titleInput.value = payload.title;
        }

        var messages = ['Berhasil mengimpor ' + questions.length + ' butir soal ke daftar.'];
        var warnings = Array.isArray(payload.warnings) ? payload.warnings : [];
        warnings.forEach(function (w) { messages.push('! ' + w); });

        showImportFeedback(warnings.length > 0 ? 'warning' : 'success', messages);
    } catch (err) {
        showImportFeedback('error', ['Terjadi kesalahan jaringan saat memproses impor soal.']);
    } finally {
        btn.disabled = false;
        btn.textContent = originalText;
    }
}
</script>
