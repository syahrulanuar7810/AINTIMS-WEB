@extends('layouts.app')

@section('title', 'Setup Dashboard (v2) — ' . $trs)

@section('styles')
<style>
    :root {
        --pb: #004085;
        --pb-bg: #eff6ff;
        --pb-border: #bfdbfe;
        --pb-shadow: rgba(0,64,133,.25);
    }

    body { background: #f1f5f9 !important; color: #0f172a !important; }

    /* TOP STRIP */
    .v2-top-strip { display:grid; grid-template-columns:auto 1fr auto; gap:12px; margin-bottom:12px; align-items:start; }
    .v2-card { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:14px 16px; box-shadow:0 2px 8px rgba(15,23,42,.04); }
    .v2-card-title { font-size:11px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:.5px; margin-bottom:8px; display:flex; align-items:center; gap:6px; }
    .info-qr-card { display:flex; align-items:center; gap:14px; }
    .info-qr-card .qr-box img { width:82px; height:82px; border-radius:6px; display:block; }
    .info-qr-card .qr-label { font-size:9px; font-weight:700; color:var(--pb); text-align:center; margin-top:3px; }
    .info-qr-card .qr-div { width:1px; background:#e2e8f0; align-self:stretch; }
    .trs-badge { display:inline-block; background:var(--pb-bg); border:1px solid var(--pb-border); color:var(--pb); font-weight:800; font-size:9.5px; padding:1px 7px; border-radius:5px; letter-spacing:.4px; margin-bottom:4px; }
    .info-dg { display:grid; grid-template-columns:auto 1fr; gap:1px 8px; font-size:11px; line-height:1.55; color:#475569; }
    .info-dg .lbl { font-weight:700; white-space:nowrap; }
    .info-dg .val { font-weight:700; color:#0f172a; word-break:break-word; }
    .mat-table th { font-size:9.5px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:#64748b; padding:4px 8px; background:#f8fafc; border-bottom:1px solid #e2e8f0; }
    .mat-table td { padding:3px 8px; border-bottom:1px solid #f1f5f9; vertical-align:middle; font-size:10.5px; }
    .dz2 { border:2px dashed #cbd5e1; border-radius:8px; background:#f8fafc; text-align:center; cursor:pointer; padding:7px 10px; font-size:10px; font-weight:700; color:#64748b; transition:all .25s; }
    .dz2:hover { border-color:var(--pb); background:var(--pb-bg); color:var(--pb); }
    .dz2 i { font-size:16px; display:block; margin-bottom:1px; color:var(--pb); }
    .obsidian-input { background:#fff !important; border:1.5px solid #cbd5e1 !important; color:#0f172a !important; border-radius:7px !important; font-weight:600 !important; font-size:11px !important; padding:4px 8px !important; height:auto !important; }
    .obsidian-input:focus { border-color:var(--pb) !important; box-shadow:0 0 0 3px var(--pb-shadow) !important; }

    /* QUESTION GRID */
    .v2-qgrid { display:grid; grid-template-columns:repeat(5,1fr); gap:10px; }
    .v2-qcard { background:#fff; border:1px solid #e2e8f0; border-radius:9px; padding:10px; display:flex; flex-direction:column; }
    .qcard-hdr { display:flex; justify-content:space-between; align-items:center; margin-bottom:5px; }
    .qcard-num { font-size:9.5px; font-weight:800; background:var(--pb-bg); color:var(--pb); border:1px solid var(--pb-border); border-radius:4px; padding:1px 5px; }
    .qcard-q { width:100%; font-size:10.5px !important; padding:3px 6px !important; height:auto !important; border-radius:6px !important; font-weight:600 !important; background:#f8fafc !important; border:1.5px solid #e2e8f0 !important; color:#0f172a !important; margin-bottom:5px; }
    .qcard-q:focus { border-color:var(--pb) !important; background:#fff !important; box-shadow:0 0 0 2px var(--pb-shadow) !important; outline:none; }
    .ans-row { display:flex; align-items:center; gap:4px; background:#f8fafc; border:1px solid #e8ecf0; border-radius:5px; padding:2px 5px; margin-bottom:3px; }
    .ans-row:hover { border-color:var(--pb-border); background:var(--pb-bg); }
    .ans-lbl { font-size:10px; font-weight:800; color:var(--pb); min-width:14px; text-align:center; flex-shrink:0; }
    .ans-chk { width:12px; height:12px; cursor:pointer; accent-color:var(--pb); flex-shrink:0; }
    .ans-txt { flex-grow:1; font-size:10px !important; padding:1px 4px !important; height:auto !important; border-radius:4px !important; background:transparent !important; border:none !important; color:#0f172a !important; font-weight:600 !important; }
    .ans-txt:focus { background:#fff !important; border:1px solid var(--pb-border) !important; outline:none !important; box-shadow:none !important; }
    .qcard-ftr { display:flex; align-items:center; justify-content:space-between; margin-top:6px; padding-top:5px; border-top:1px solid #f1f5f9; gap:6px; }
    .pts-inp { width:46px; font-size:10px !important; padding:2px 4px !important; height:auto !important; border-radius:5px !important; text-align:center; }
    .btn-v2-save { background:var(--pb); border:none; color:#fff; font-weight:800; font-size:11px; border-radius:7px; padding:5px 14px; transition:all .2s; cursor:pointer; }
    .btn-v2-save:hover { opacity:.88; box-shadow:0 3px 10px var(--pb-shadow); }
    .text-pb { color:var(--pb); }

    /* 100% Pure Black and Bold Back Button */
    .btn-back-nav {
        background-color: transparent !important;
        border: 1.5px solid #000000 !important;
        color: #000000 !important;
        font-weight: 800 !important;
        font-size: 11.5px !important;
        border-radius: 4px !important;
        padding: 4px 12px !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        text-transform: uppercase !important;
    }
    .btn-back-nav i {
        color: #000000 !important;
        transition: color 0.2s ease-in-out !important;
    }
    .btn-back-nav:hover {
        background-color: #000000 !important;
        color: #ffffff !important;
        border-color: #000000 !important;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.35) !important;
        text-decoration: none !important;
    }
    .btn-back-nav:hover i {
        color: #ffffff !important;
    }

    @media(max-width:1400px){.v2-qgrid{grid-template-columns:repeat(4,1fr);}}
    @media(max-width:1100px){.v2-qgrid{grid-template-columns:repeat(3,1fr);} .v2-top-strip{grid-template-columns:1fr 1fr;}}
    @media(max-width:768px) {.v2-qgrid{grid-template-columns:repeat(2,1fr);} .v2-top-strip{grid-template-columns:1fr;}}
</style>
@endsection

@section('content')
<div class="container-fluid px-4 mb-5">

    {{-- NAVIGASI ATAS --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="{{ $backUrl }}" class="btn btn-back-nav me-2">
                <i class="bi bi-arrow-left"></i> {{ $backLabel }}
            </a>
            <span class="text-muted small">/ Setup — Wide Grid View (v2)</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ request()->fullUrlWithQuery(['layout' => 'v1']) }}" class="btn btn-sm" style="background:#fef9ee;border:1.5px solid #fbbf24;color:#b45309;font-weight:700;font-size:11px;">
                <i class="bi bi-layout-sidebar me-1"></i> Back to Classic View (v1)
            </a>
            <a href="{{ route('public.quiz') }}?trs={{ urlencode($trs) }}" target="_blank" class="btn btn-outline-primary btn-sm" style="font-size:11px;font-weight:700;">
                <i class="bi bi-eye"></i> Preview Quiz
            </a>
        </div>
    </div>

    {{-- JALUR ATAS --}}
    <div class="v2-top-strip">

        {{-- Panel 1: Maklumat + QR --}}
        <div class="v2-card">
            <div class="v2-card-title"><i class="bi bi-info-circle-fill text-pb"></i> Training Info & QR</div>
            <div class="info-qr-card">
                <div class="qr-box">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode($quizUrl) }}" alt="Quiz QR">
                    <div class="qr-label"><i class="bi bi-qr-code-scan"></i> Scan for Quiz</div>
                </div>
                <div class="qr-div"></div>
                <div>
                    <div class="trs-badge">TRS: {{ $trs }}</div>
                    <div style="font-size:12px;font-weight:700;line-height:1.3;max-width:220px;word-break:break-word;color:#0f172a;margin-bottom:6px;">{{ $training->TName }}</div>
                    <div class="info-dg">
                        <span class="lbl">Date:</span>       <span class="val">{{ \Carbon\Carbon::parse($training->TSDate)->format('d/m/Y') }}</span>
                        <span class="lbl">Venue:</span>      <span class="val">{{ $training->Venue ?? 'TBA' }}</span>
                        <span class="lbl">Trainer:</span>    <span class="val">{{ $training->TrainerName ?? 'N/A' }}</span>
                        <span class="lbl">Target Pax:</span> <span class="val">{{ $training->Target }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Panel 2: Bahan Latihan --}}
        <div class="v2-card">
            <div class="v2-card-title"><i class="bi bi-folder-symlink text-pb"></i> Training Materials</div>
            <div style="max-height:95px;overflow-y:auto;margin-bottom:8px;">
                <table class="mat-table w-100">
                    <thead><tr><th>File</th><th style="text-align:center;">Actions</th></tr></thead>
                    <tbody id="handoutListBody">
                        @forelse($handouts as $h)
                            <tr id="handout_row_{{ $h->id }}">
                                <td>
                                    <i class="bi bi-file-earmark-text text-pb me-1"></i>{{ \Illuminate\Support\Str::limit($h->original_name, 30) }}
                                    <span style="color:#94a3b8;font-size:9px;display:block;">{{ $h->formatted_size }}</span>
                                </td>
                                <td style="text-align:center;white-space:nowrap;">
                                    <a href="{{ route('training.handouts.download', $h->id) }}" class="btn btn-sm btn-outline-info" style="padding:1px 5px;font-size:9.5px;" title="Download"><i class="bi bi-download"></i></a>
                                    <button class="btn btn-sm btn-outline-danger" style="padding:1px 5px;font-size:9.5px;" onclick="deleteHandout({{ $h->id }})" title="Delete"><i class="bi bi-trash"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr id="emptyHandoutsRow"><td colspan="2" style="text-align:center;color:#94a3b8;font-size:10px;padding:10px;">No handouts uploaded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <form id="uploadHandoutForm" enctype="multipart/form-data">
                @csrf
                <div class="dz2" onclick="document.getElementById('handout_file').click()">
                    <i class="bi bi-cloud-arrow-up"></i> Click or Drop File (max 50MB)
                    <input type="file" id="handout_file" name="handout_file" class="d-none" onchange="uploadFileAjax(this)">
                </div>
            </form>
        </div>

        {{-- Panel 3: Konfigurasi Kuiz + Simpan --}}
        <div class="v2-card" style="min-width:310px;">
            <div class="v2-card-title"><i class="bi bi-sliders text-pb"></i> Quiz Configuration</div>
            <div class="row g-2 align-items-end">
                <div class="col-5">
                    <label style="font-size:9.5px;font-weight:800;color:#64748b;display:block;margin-bottom:2px;">PASSING SCORE (%)</label>
                    <input type="number" id="quiz_passing_score" class="form-control obsidian-input" value="{{ $quiz ? $quiz->passing_score : 70 }}" min="1" max="100">
                </div>
                <div class="col-4">
                    <label style="font-size:9.5px;font-weight:800;color:#64748b;display:block;margin-bottom:2px;">TIME (MINS)</label>
                    <input type="number" id="quiz_time_limit" class="form-control obsidian-input" value="{{ $quiz ? $quiz->time_limit_minutes : 0 }}" min="0" placeholder="0=inf">
                </div>
                <div class="col-12">
                    <label style="font-size:9.5px;font-weight:800;color:#64748b;display:block;margin-bottom:2px;">QUIZ TITLE</label>
                    <input type="text" id="quiz_title" class="form-control obsidian-input" value="{{ $quiz ? $quiz->title : 'Post-Training Assessment Quiz' }}" required>
                </div>
                <div class="col-12 d-flex justify-content-between align-items-center pt-1 border-top">
                    <span class="text-muted" style="font-size:10px;"><i class="bi bi-list-check me-1 text-pb"></i>Questions: <strong id="qCountDisplay">0</strong> / 10</span>
                    <button type="button" class="btn-v2-save" onclick="saveQuizSetup()">
                        <i class="bi bi-check-circle-fill me-1"></i> Save Quiz
                    </button>
                </div>
            </div>
        </div>

    </div>

    {{-- PENGEPALA GRID --}}
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span style="font-size:0.92rem;font-weight:700;color:#0f172a;">
            <i class="bi bi-patch-question-fill text-pb me-2"></i>Question Bank
            <span style="font-size:11px;font-weight:400;color:#64748b;"> — 5 columns × 2 rows = 10 questions visible without scrolling</span>
        </span>
    </div>

    {{-- GRID SOALAN 5×2 --}}
    <form id="quizSetupForm">
        @csrf
        <div class="v2-qgrid" id="questionsGridV2"></div>
    </form>

</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const quizQuestions = {!! json_encode($quiz ? $quiz->questions : []) !!};
    initGrid(quizQuestions);
});

function escapeA(s) {
    return String(s).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function initGrid(existing) {
    const grid = document.getElementById('questionsGridV2');
    grid.innerHTML = '';
    for (let i = 0; i < 10; i++) {
        const d = (existing && existing[i]) ? existing[i] : null;
        grid.appendChild(buildCard(i + 1, d));
    }
    updateCount();
}

function buildCard(num, d) {
    const qId     = num;
    const qText   = d ? d.question_text : '';
    const qPts    = d ? d.points : 10;
    const isMulti = d ? (d.is_multiple === true || d.is_multiple === 1) : false;

    let corr = [];
    if (d) {
        if (Array.isArray(d.correct_answer)) corr = d.correct_answer.map(Number);
        else if (d.correct_answer !== null && d.correct_answer !== undefined) corr = [Number(d.correct_answer)];
    } else { corr = [0]; }

    const opts = (d && d.options && d.options.length) ? d.options : ['Option A','Option B','Option C','Option D'];

    const card = document.createElement('div');
    card.className = 'v2-qcard';
    card.id = `vq_${qId}`;

    const rows = opts.map((o, i) => {
        const L = String.fromCharCode(65+i);
        const c = corr.includes(i) ? 'checked' : '';
        const t = isMulti ? 'checkbox' : 'radio';
        const n = isMulti ? `vqm_${qId}[]` : `vqr_${qId}`;
        return `<div class="ans-row vq-arow" data-i="${i}">
            <span class="ans-lbl">${L}.</span>
            <input type="${t}" name="${n}" value="${i}" class="ans-chk vq-chk" ${c} title="Correct">
            <input type="text" class="form-control ans-txt vq-opt" value="${escapeA(o)}" placeholder="Option ${L}">
            <button type="button" class="btn btn-link text-danger p-0" style="font-size:11px;line-height:1;" onclick="vRm(this,${qId})" title="Remove">×</button>
        </div>`;
    }).join('');

    card.innerHTML = `
        <div class="qcard-hdr">
            <span class="qcard-num">Q${String(qId).padStart(2,'0')}</span>
            <div class="form-check form-switch mb-0" style="padding-left:2rem;" title="Toggle Single/Multi correct">
                <input class="form-check-input vq-mt" type="checkbox" id="vmt_${qId}" ${isMulti?'checked':''} onchange="vTgl(this,${qId})" style="cursor:pointer;width:26px;height:14px;">
                <label class="vq-tl" for="vmt_${qId}" style="font-size:8.5px;font-weight:800;color:#64748b;cursor:pointer;margin:0;">${isMulti?'MULTI':'SINGLE'}</label>
            </div>
        </div>
        <input type="text" class="form-control qcard-q vq-qt" value="${escapeA(qText)}" placeholder="Q${qId}. Enter question text here…" oninput="updateCount()">
        <div class="vq-ac" style="flex-grow:1;">${rows}</div>
        <div class="qcard-ftr">
            <button type="button" class="btn btn-link p-0" style="font-size:9.5px;color:var(--pb);font-weight:700;" onclick="vAdd(${qId})">+ Option</button>
            <div style="display:flex;align-items:center;gap:3px;">
                <label style="font-size:8.5px;font-weight:800;color:#64748b;margin:0;white-space:nowrap;">PTS:</label>
                <input type="number" class="form-control obsidian-input pts-inp vq-pts" value="${qPts}" min="1">
            </div>
        </div>`;
    return card;
}

function vTgl(tog, qId) {
    const c = document.getElementById(`vq_${qId}`);
    const m = tog.checked;
    c.querySelector('.vq-tl').textContent = m ? 'MULTI' : 'SINGLE';
    c.querySelectorAll('.vq-chk').forEach(inp => {
        inp.type = m ? 'checkbox' : 'radio';
        inp.name = m ? `vqm_${qId}[]` : `vqr_${qId}`;
        if (!m) inp.checked = false;
    });
    if (!m) { const f = c.querySelector('.vq-chk'); if(f) f.checked=true; }
}

function vRm(btn, qId) {
    const row = btn.closest('.vq-arow');
    const con = row.closest('.vq-ac');
    if (con.querySelectorAll('.vq-arow').length <= 2) { alert('Min 2 options required.'); return; }
    row.remove(); vReIdx(con, qId);
}

function vAdd(qId) {
    const c = document.getElementById(`vq_${qId}`);
    const con = c.querySelector('.vq-ac');
    const m = c.querySelector('.vq-mt').checked;
    const n = con.querySelectorAll('.vq-arow').length;
    if (n >= 6) { alert('Max 6 options.'); return; }
    const L = String.fromCharCode(65+n);
    const t = m ? 'checkbox' : 'radio', nm = m ? `vqm_${qId}[]` : `vqr_${qId}`;
    const row = document.createElement('div');
    row.className = 'ans-row vq-arow'; row.dataset.i = n;
    row.innerHTML = `
        <span class="ans-lbl">${L}.</span>
        <input type="${t}" name="${nm}" value="${n}" class="ans-chk vq-chk" title="Correct">
        <input type="text" class="form-control ans-txt vq-opt" value="" placeholder="Option ${L}">
        <button type="button" class="btn btn-link text-danger p-0" style="font-size:11px;line-height:1;" onclick="vRm(this,${qId})" title="Remove">×</button>`;
    con.appendChild(row);
}

function vReIdx(con, qId) {
    const m = con.closest('.v2-qcard').querySelector('.vq-mt').checked;
    con.querySelectorAll('.vq-arow').forEach((r, i) => {
        const L = String.fromCharCode(65+i);
        r.dataset.i=i;
        r.querySelector('.ans-lbl').textContent = L+'.';
        r.querySelector('.vq-chk').value = i;
        r.querySelector('.vq-chk').type  = m ? 'checkbox' : 'radio';
        r.querySelector('.vq-chk').name  = m ? `vqm_${qId}[]` : `vqr_${qId}`;
        r.querySelector('.vq-opt').placeholder = `Option ${L}`;
    });
}

function updateCount() {
    const n = Array.from(document.querySelectorAll('.vq-qt')).filter(e=>e.value.trim()!=='').length;
    const el = document.getElementById('qCountDisplay'); if(el) el.textContent=n;
}

async function uploadFileAjax(input) {
    if (!input.files||!input.files[0]) return;
    const fd = new FormData(); fd.append('handout_file', input.files[0]);
    try {
        const r = await fetch('{{ route("training.handouts.upload",$trs) }}',{ method:'POST', headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'}, body:fd });
        const d = await r.json();
        if(d.success){alert('Uploaded!');location.reload();}else alert(d.message||'Upload failed.');
    } catch(e){alert('Error uploading.');}
}

async function deleteHandout(id) {
    if(!confirm('Delete this handout?')) return;
    try {
        const r = await fetch(`/training/handouts/${id}`,{method:'DELETE',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'}});
        const d = await r.json(); if(d.success) document.getElementById(`handout_row_${id}`).remove();
    } catch(e){alert('Error deleting.');}
}

async function saveQuizSetup() {
    const title = document.getElementById('quiz_title').value;
    const ps    = document.getElementById('quiz_passing_score').value;
    const tl    = document.getElementById('quiz_time_limit').value;
    const qs    = [];
    document.querySelectorAll('.v2-qcard').forEach(card => {
        const qt = card.querySelector('.vq-qt').value.trim();
        if(!qt) return;
        const pts  = card.querySelector('.vq-pts').value;
        const m    = card.querySelector('.vq-mt').checked;
        const opts = Array.from(card.querySelectorAll('.vq-opt')).map(e=>e.value.trim()).filter(v=>v!=='');
        const corr = Array.from(card.querySelectorAll('.vq-chk:checked')).map(e=>parseInt(e.value));
        const ca   = m ? corr : (corr.length ? String(corr[0]) : '0');
        if(opts.length>=2) qs.push({question_text:qt, options:opts, correct_answer:ca, is_multiple:m, points:pts});
    });
    if(!qs.length){alert('Add at least one question.');return;}
    try {
        const r = await fetch('/api/quiz/{{ $trs }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'},body:JSON.stringify({title,passing_score:ps,time_limit_minutes:tl,questions:qs})});
        const d = await r.json();
        if(d.success) alert('Quiz saved!');
        else alert(d.message||'Error saving quiz.');
    } catch(e){alert('Failed to save quiz.');}
}
</script>
@endsection
