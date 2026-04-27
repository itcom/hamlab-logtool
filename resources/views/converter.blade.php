<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>QSO Log Converter</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg-primary: #0a0e1a;
            --bg-secondary: #111827;
            --bg-card: rgba(17, 24, 39, 0.7);
            --bg-glass: rgba(255, 255, 255, 0.03);
            --border: rgba(255, 255, 255, 0.08);
            --border-active: rgba(99, 102, 241, 0.5);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --accent: #6366f1;
            --accent-light: #818cf8;
            --accent-glow: rgba(99, 102, 241, 0.15);
            --success: #10b981;
            --success-glow: rgba(16, 185, 129, 0.15);
            --warning: #f59e0b;
            --error: #ef4444;
            --radius: 12px;
            --radius-lg: 16px;
        }

        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            line-height: 1.6;
        }

        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(ellipse at 20% 20%, rgba(99, 102, 241, 0.08) 0%, transparent 50%),
                        radial-gradient(ellipse at 80% 80%, rgba(16, 185, 129, 0.05) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
            position: relative;
            z-index: 1;
        }

        header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        header h1 {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--accent-light), var(--success));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        header p {
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            backdrop-filter: blur(20px);
            padding: 1.75rem;
            margin-bottom: 1.5rem;
            transition: border-color 0.3s;
        }

        .card:hover { border-color: rgba(255,255,255,0.12); }

        .card-title {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            color: var(--text-primary);
        }

        .card-title .step {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: var(--accent-glow);
            color: var(--accent-light);
            font-size: 0.8rem;
            font-weight: 700;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group { margin-bottom: 1rem; }

        label {
            display: block;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 0.4rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        select, input[type="date"] {
            width: 100%;
            padding: 0.65rem 0.9rem;
            background: var(--bg-glass);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text-primary);
            font-family: inherit;
            font-size: 0.9rem;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            -webkit-appearance: none;
        }

        select:focus, input[type="date"]:focus {
            border-color: var(--border-active);
            box-shadow: 0 0 0 3px var(--accent-glow);
        }

        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(0.7);
            cursor: pointer;
        }

        /* Drop zone */
        .dropzone {
            border: 2px dashed var(--border);
            border-radius: var(--radius);
            padding: 2.5rem 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .dropzone:hover, .dropzone.drag-over {
            border-color: var(--accent);
            background: var(--accent-glow);
        }

        .dropzone.has-file {
            border-color: var(--success);
            background: var(--success-glow);
        }

        .dropzone-icon {
            font-size: 2.5rem;
            margin-bottom: 0.75rem;
            display: block;
        }

        .dropzone-text {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .dropzone-text strong { color: var(--accent-light); }

        .dropzone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
        }

        .file-info {
            margin-top: 0.75rem;
            font-size: 0.85rem;
            color: var(--success);
            font-weight: 500;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.7rem 1.5rem;
            border: none;
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent), #4f46e5);
            color: white;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), #059669);
            color: white;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .btn-success:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
        }

        .actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.25rem;
        }

        /* Stats */
        .stats {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }

        .stat {
            flex: 1;
            padding: 1rem;
            background: var(--bg-glass);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            text-align: center;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--accent-light);
        }

        .stat-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 0.2rem;
        }

        /* Table */
        .table-wrap {
            overflow-x: auto;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            max-height: 450px;
            overflow-y: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
            white-space: nowrap;
        }

        thead th {
            position: sticky;
            top: 0;
            background: var(--bg-secondary);
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-size: 0.7rem;
            padding: 0.7rem 0.8rem;
            border-bottom: 1px solid var(--border);
            text-align: left;
            z-index: 1;
        }

        tbody tr {
            transition: background 0.15s;
        }

        tbody tr:hover {
            background: rgba(99, 102, 241, 0.05);
        }

        tbody td {
            padding: 0.55rem 0.8rem;
            border-bottom: 1px solid rgba(255,255,255,0.03);
            color: var(--text-secondary);
        }

        tbody td:first-child {
            color: var(--text-primary);
            font-weight: 500;
        }

        /* Alerts */
        .alert {
            padding: 0.8rem 1rem;
            border-radius: var(--radius);
            font-size: 0.85rem;
            margin-bottom: 1rem;
            display: none;
        }

        .alert.show { display: block; }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
        }

        /* Spinner */
        .spinner {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255,255,255,0.2);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .hidden { display: none !important; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in { animation: fadeIn 0.4s ease-out; }

        @media (max-width: 640px) {
            .form-row { grid-template-columns: 1fr; }
            .stats { flex-direction: column; }
            .container { padding: 1rem; }
            header h1 { font-size: 1.5rem; }
        }
    </style>
</head>
<body>
<div class="container">
    <header>
        <h1>📡 QSO Log Converter</h1>
        <p>アマチュア無線QSOログの形式変換ツール</p>
    </header>

    <div id="alertError" class="alert alert-error"></div>

    {{-- Step 1: File Upload --}}
    <div class="card">
        <div class="card-title"><span class="step">1</span> ファイル選択と形式設定</div>
        <div class="form-row">
            <div class="form-group">
                <label for="inputFormat">入力形式</label>
                <select id="inputFormat">
                    @foreach($formats as $f)
                        <option value="{{ $f['name'] }}">{{ $f['displayName'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="outputFormat">出力形式</label>
                <select id="outputFormat">
                    @foreach($formats as $f)
                        <option value="{{ $f['name'] }}" @if($loop->last) selected @endif>{{ $f['displayName'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="dropzone" id="dropzone">
            <span class="dropzone-icon">📂</span>
            <div class="dropzone-text"><strong>クリック</strong>または<strong>ドラッグ&amp;ドロップ</strong>でCSVファイルを選択</div>
            <div class="file-info hidden" id="fileInfo"></div>
            <input type="file" id="fileInput" accept=".csv,.txt">
        </div>
    </div>

    {{-- Step 2: Date Filter --}}
    <div class="card">
        <div class="card-title"><span class="step">2</span> 日付フィルタ</div>
        <div class="form-row">
            <div class="form-group">
                <label for="dateFrom">開始日</label>
                <input type="date" id="dateFrom">
            </div>
            <div class="form-group">
                <label for="dateTo">終了日</label>
                <input type="date" id="dateTo">
            </div>
        </div>
        <div class="actions">
            <button class="btn btn-primary" id="btnPreview" disabled>
                <span id="btnPreviewText">プレビュー</span>
                <span class="spinner hidden" id="previewSpinner"></span>
            </button>
        </div>
    </div>

    {{-- Step 3: Preview & Download --}}
    <div class="card hidden" id="previewCard">
        <div class="card-title"><span class="step">3</span> プレビュー &amp; ダウンロード</div>

        <div class="stats" id="stats">
            <div class="stat">
                <div class="stat-value" id="totalCount">-</div>
                <div class="stat-label">全レコード</div>
            </div>
            <div class="stat">
                <div class="stat-value" id="filteredCount">-</div>
                <div class="stat-label">フィルタ後</div>
            </div>
            <div class="stat">
                <div class="stat-value" id="dateRange">-</div>
                <div class="stat-label">日付範囲</div>
            </div>
        </div>

        <div class="table-wrap" id="tableWrap">
            <table>
                <thead>
                    <tr>
                        <th>CallSign</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>TZ</th>
                        <th>RST→</th>
                        <th>RST←</th>
                        <th>Freq</th>
                        <th>Mode</th>
                        <th>Operator</th>
                        <th>JCC/JCG</th>
                        <th>GL</th>
                        <th>QSL</th>
                        <th>QTH</th>
                    </tr>
                </thead>
                <tbody id="previewBody"></tbody>
            </table>
        </div>

        <div class="actions">
            <button class="btn btn-success" id="btnConvert">
                ⬇ 変換してダウンロード
            </button>
        </div>
    </div>
</div>

<script>
(function() {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('fileInput');
    const fileInfo = document.getElementById('fileInfo');
    const btnPreview = document.getElementById('btnPreview');
    const btnPreviewText = document.getElementById('btnPreviewText');
    const previewSpinner = document.getElementById('previewSpinner');
    const previewCard = document.getElementById('previewCard');
    const previewBody = document.getElementById('previewBody');
    const alertError = document.getElementById('alertError');
    const btnConvert = document.getElementById('btnConvert');

    let selectedFile = null;

    // Drag & Drop
    ['dragenter','dragover'].forEach(e => {
        dropzone.addEventListener(e, ev => { ev.preventDefault(); dropzone.classList.add('drag-over'); });
    });
    ['dragleave','drop'].forEach(e => {
        dropzone.addEventListener(e, ev => { ev.preventDefault(); dropzone.classList.remove('drag-over'); });
    });
    dropzone.addEventListener('drop', ev => {
        if (ev.dataTransfer.files.length) handleFile(ev.dataTransfer.files[0]);
    });
    fileInput.addEventListener('change', () => {
        if (fileInput.files.length) handleFile(fileInput.files[0]);
    });

    function handleFile(file) {
        selectedFile = file;
        fileInfo.textContent = '✓ ' + file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
        fileInfo.classList.remove('hidden');
        dropzone.classList.add('has-file');
        btnPreview.disabled = false;
        hideError();
    }

    function showError(msg) {
        alertError.textContent = msg;
        alertError.classList.add('show');
    }

    function hideError() {
        alertError.classList.remove('show');
    }

    // Preview
    btnPreview.addEventListener('click', async () => {
        if (!selectedFile) return;
        hideError();
        btnPreview.disabled = true;
        btnPreviewText.textContent = '読み込み中...';
        previewSpinner.classList.remove('hidden');

        const fd = new FormData();
        fd.append('file', selectedFile);
        fd.append('input_format', document.getElementById('inputFormat').value);
        fd.append('date_from', document.getElementById('dateFrom').value);
        fd.append('date_to', document.getElementById('dateTo').value);

        try {
            const res = await fetch('{{ route("converter.preview") }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd,
            });
            const data = await res.json();
            if (!res.ok) { showError(data.error || 'エラーが発生しました'); return; }

            document.getElementById('totalCount').textContent = data.totalCount.toLocaleString();
            document.getElementById('filteredCount').textContent = data.filteredCount.toLocaleString();
            document.getElementById('dateRange').textContent = data.minDate && data.maxDate
                ? data.minDate + ' ~ ' + data.maxDate : '-';

            previewBody.innerHTML = '';
            data.preview.forEach(r => {
                const tr = document.createElement('tr');
                ['callSign','date','time','timeZone','rstSent','rstReceived','frequency','mode','operator','jccJcg','gridLocator','qsl','qth'].forEach(k => {
                    const td = document.createElement('td');
                    td.textContent = r[k] || '';
                    tr.appendChild(td);
                });
                previewBody.appendChild(tr);
            });

            previewCard.classList.remove('hidden');
            previewCard.classList.add('fade-in');
        } catch (e) {
            showError('通信エラー: ' + e.message);
        } finally {
            btnPreview.disabled = false;
            btnPreviewText.textContent = 'プレビュー';
            previewSpinner.classList.add('hidden');
        }
    });

    // Convert & Download
    btnConvert.addEventListener('click', async () => {
        if (!selectedFile) return;
        hideError();
        btnConvert.disabled = true;
        btnConvert.textContent = '変換中...';

        const fd = new FormData();
        fd.append('file', selectedFile);
        fd.append('input_format', document.getElementById('inputFormat').value);
        fd.append('output_format', document.getElementById('outputFormat').value);
        fd.append('date_from', document.getElementById('dateFrom').value);
        fd.append('date_to', document.getElementById('dateTo').value);

        try {
            const res = await fetch('{{ route("converter.convert") }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf },
                body: fd,
            });

            if (!res.ok) {
                const err = await res.json();
                showError(err.error || '変換に失敗しました');
                return;
            }

            // ファイル名を生成（サーバーヘッダーが取得できない場合のフォールバック付き）
            const now = new Date();
            const ts = now.getFullYear().toString() +
                String(now.getMonth()+1).padStart(2,'0') +
                String(now.getDate()).padStart(2,'0') + '_' +
                String(now.getHours()).padStart(2,'0') +
                String(now.getMinutes()).padStart(2,'0') +
                String(now.getSeconds()).padStart(2,'0');
            const cd = res.headers.get('Content-Disposition') || '';
            const match = cd.match(/filename="?(.+?)"?$/);
            const filename = match ? match[1] : 'converted_' + ts + '.csv';

            const blob = await res.blob();
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(url);
        } catch (e) {
            showError('通信エラー: ' + e.message);
        } finally {
            btnConvert.disabled = false;
            btnConvert.textContent = '⬇ 変換してダウンロード';
        }
    });
})();
</script>
</body>
</html>
