@extends('layouts.app')

@section('title', 'HG05-B: Training Handouts & Quiz Setup — ' . $trs)

@section('styles')
<style>
    :root {
        --pastel-blue-color: #004085; /* dark blue */
        --pastel-blue-bg: #eff6ff; /* blue-50 */
        --pastel-blue-border: #bfdbfe; /* blue-200 */
        --pastel-blue-focus-shadow: rgba(0, 64, 133, 0.25);
        --pastel-blue-hover-bg: #dbeafe; /* blue-100 */
    }

    body {
        background-color: #f3f4f6 !important;
        color: #0f172a !important;
    }

    .tab-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 4px 15px rgba(15, 23, 42, 0.05);
    }

    .setup-dashboard-row {
        height: calc(100vh - 165px);
        min-height: 560px;
    }
    
    .header-qr-box {
        background: var(--pastel-blue-bg);
        border: 1px solid var(--pastel-blue-border);
        border-radius: 10px;
        padding: 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
    }

    .trs-tag-blue {
        display: inline-block;
        background: var(--pastel-blue-bg);
        border: 1px solid var(--pastel-blue-border);
        color: var(--pastel-blue-color);
        font-weight: 800;
        font-size: 11px;
        padding: 3px 10px;
        border-radius: 6px;
        letter-spacing: 0.5px;
        margin-bottom: 12px;
    }

    .text-pastel-blue {
        color: var(--pastel-blue-color);
    }

    .btn-outline-pastel-blue {
        color: var(--pastel-blue-color);
        border-color: var(--pastel-blue-color);
        font-weight: 700;
    }

    .btn-outline-pastel-blue:hover {
        color: #ffffff;
        background-color: var(--pastel-blue-color);
        border-color: var(--pastel-blue-color);
    }

    .dropzone-box {
        border: 2px dashed #cbd5e1;
        background: #f8fafc;
        border-radius: 12px;
        padding: 30px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-bottom: 20px;
    }

    .dropzone-box:hover {
        border-color: var(--pastel-blue-color);
        background: var(--pastel-blue-bg);
    }
    
    .obsidian-input {
        background-color: #ffffff !important;
        border: 1.5px solid #cbd5e1 !important;
        color: #0f172a !important;
        border-radius: 8px !important;
        font-weight: 600 !important;
    }

    .obsidian-input:focus {
        border-color: var(--pastel-blue-color) !important;
        box-shadow: 0 0 0 3px var(--pastel-blue-focus-shadow) !important;
    }

    .table-obsidian th {
        background-color: #f8fafc;
        color: #475569;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1.5px solid #e2e8f0;
        padding: 10px 14px;
    }

    .table-obsidian td {
        border-bottom: 1px solid #f1f5f9;
        padding: 12px 14px;
        font-size: 12px;
        vertical-align: middle;
    }

    .btn-pastel-blue-solid {
        background: #004085 !important;
        border: 2px solid #004085 !important;
        color: #ffffff !important;
        font-weight: 800 !important;
        border-radius: 8px !important;
        padding: 8px 18px !important;
        transition: all 0.2s ease-in-out !important;
    }

    .btn-pastel-blue-solid:hover {
        background: #ffffff !important;
        border-color: #004085 !important;
        color: #004085 !important;
        box-shadow: 0 0 10px rgba(0, 64, 133, 0.35) !important;
    }
    
    .badge-pastel-blue {
        background-color: var(--pastel-blue-bg);
        color: var(--pastel-blue-color);
        border: 1px solid var(--pastel-blue-border);
    }

    #questionsContainerSetup {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .question-card-setup {
        width: calc(50% - 6px);
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 0px !important;
    }

    @media (max-width: 991px) {
        .question-card-setup {
            width: 100%;
        }
    }

    /* Numbered answer row layout */
    .answer-row {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 3px 6px;
    }

    .answer-row:hover {
        border-color: var(--pastel-blue-border);
        background: var(--pastel-blue-bg);
    }

    .answer-num {
        font-size: 11px;
        font-weight: 800;
        color: var(--pastel-blue-color);
        min-width: 16px;
        text-align: center;
        flex-shrink: 0;
    }

    .q-correct-check {
        width: 14px;
        height: 14px;
        cursor: pointer;
        accent-color: var(--pastel-blue-color);
        flex-shrink: 0;
    }

    .answers-container {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }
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
</style>
@endsection

@section('content')
<div class="container-fluid px-4 mb-5">
    
    <!-- Top Bar Navigation -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="{{ $backUrl }}" class="btn btn-back-nav me-2">
                <i class="bi bi-arrow-left"></i> {{ $backLabel }}
            </a>
            <span class="text-muted small">/ Session Setup Dashboard</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted" style="font-size:10px;">Switch View:</span>
            <a href="{{ request()->fullUrlWithQuery(['layout' => 'v2']) }}" class="btn btn-sm" style="background:#f0fdf4; border:1.5px solid #86efac; color:#16a34a; font-weight:700; font-size:10px;">
                <i class="bi bi-grid-3x3-gap-fill me-1"></i> v2 Grid
            </a>
            <a href="{{ request()->fullUrlWithQuery(['layout' => 'v3']) }}" class="btn btn-sm" style="background:#f0f9ff; border:1.5px solid #7dd3fc; color:#004085; font-weight:700; font-size:10px;">
                <i class="bi bi-pencil-square me-1"></i> v3 Focus Builder
            </a>
            <a href="{{ route('public.quiz') }}?trs={{ urlencode($trs) }}" target="_blank" class="btn btn-outline-pastel-blue btn-sm">
                <i class="bi bi-eye"></i> Preview Public Mobile Quiz
            </a>
        </div>
    </div>

    <!-- 2-Column Dashboard Grid -->
    <div class="row setup-dashboard-row">

        <!-- COLUMN 1: INFO, QR, & MATERIALS (Left Side - Squeezed) -->
        <div class="col-lg-4 col-md-12 mb-4 d-flex flex-column gap-3">
            
            <!-- Card 1: Info & QR combined (Details Left, QR Right) -->
            <div class="tab-card" style="padding: 16px !important;">
                <h5 class="font-weight-bold text-dark mb-3" style="font-size: 0.95rem;">
                    <i class="bi bi-info-circle-fill text-pastel-blue me-2"></i> Training Info & QR Access
                </h5>
                
                <div class="row align-items-center g-2">
                    <!-- Details Section (Left Side) -->
                    <div class="col-sm-7">
                        <div class="mb-1">
                            <span class="trs-tag-blue" style="margin-bottom: 4px !important; font-size: 10px; padding: 2px 6px;">TRS: {{ $trs }}</span>
                        </div>
                        <h6 class="font-weight-bold text-dark mb-2" style="font-size: 0.875rem; line-height: 1.25; color: #0a0c12 !important; word-break: break-word;">{{ $training->TName }}</h6>
                        
                        <div style="font-size: 11px; line-height: 1.5; color: #475569;">
                            <div class="d-flex align-items-center mb-1">
                                <span style="min-width: 65px; font-weight: 700;">Date:</span>
                                <span class="text-dark font-weight-bold">{{ \Carbon\Carbon::parse($training->TSDate)->format('d/m/Y') }}</span>
                            </div>
                            <div class="d-flex align-items-start mb-1">
                                <span style="min-width: 65px; font-weight: 700;">Venue:</span>
                                <span class="text-dark font-weight-bold" style="word-break: break-word;">{{ $training->Venue ?? 'TBA' }}</span>
                            </div>
                            <div class="d-flex align-items-start mb-1">
                                <span style="min-width: 65px; font-weight: 700;">Trainer:</span>
                                <span class="text-dark font-weight-bold" style="word-break: break-word;">{{ $training->TrainerName ?? 'N/A' }}</span>
                            </div>
                            <div class="d-flex align-items-center mb-0">
                                <span style="min-width: 65px; font-weight: 700;">Target Pax:</span>
                                <span class="text-dark font-weight-bold">{{ $training->Target }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- QR Code Section (Right Side) -->
                    <div class="col-sm-5 d-flex flex-column align-items-center justify-content-center text-center border-start" style="border-color: #e2e8f0 !important;">
                        <div class="header-qr-box p-1 mb-0" style="background: none; border: none; padding: 0 !important;">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode($quizUrl) }}" alt="Quiz QR" style="width: 100px; height: 100px; max-width: 100%; border-radius: 6px;">
                            <div class="mt-2 font-weight-bold text-dark" style="font-size: 9.5px; line-height: 1.2;">
                                <i class="bi bi-qr-code-scan me-1 text-pastel-blue"></i> Scan for Quiz
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Training Material & Hand-Outs (More Squeezed) -->
            <div class="tab-card d-flex flex-column flex-grow-1" style="min-height: 310px; padding: 16px !important;">
                <h5 class="font-weight-bold text-dark mb-1" style="font-size: 0.95rem;">
                    <i class="bi bi-folder-symlink text-pastel-blue me-2"></i> Training Material & Hand-Out
                </h5>
                <p class="text-muted mb-2" style="font-size: 11px;">Trainees can access slides and materials below.</p>

                <!-- Table on Top -->
                <div class="table-responsive mb-2" style="max-height: 140px; overflow-y: auto;">
                    <table class="table table-obsidian w-100 align-middle">
                        <thead>
                            <tr>
                                <th>File Name</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="handoutListBody">
                            @forelse($handouts as $h)
                                <tr id="handout_row_{{ $h->id }}">
                                    <td class="font-weight-bold text-dark small" title="{{ $h->original_name }}">
                                        <i class="bi bi-file-earmark-text text-pastel-blue me-2"></i>{{ \Illuminate\Support\Str::limit($h->original_name, 20) }}
                                        <span class="text-muted d-block" style="font-size: 10px;">{{ $h->formatted_size }}</span>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('training.handouts.download', $h->id) }}" class="btn btn-sm btn-outline-info me-1" style="padding: 1px 5px; font-size: 10px;" title="Download"><i class="bi bi-download"></i></a>
                                        <button type="button" class="btn btn-sm btn-outline-danger" style="padding: 1px 5px; font-size: 10px;" onclick="deleteHandout({{ $h->id }})" title="Delete"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            @empty
                                <tr id="emptyHandoutsRow">
                                    <td colspan="2" class="text-center py-3 text-muted font-italic small">No handouts uploaded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Upload Area Below -->
                <form id="uploadHandoutForm" enctype="multipart/form-data" class="mt-auto">
                    @csrf
                    <div class="dropzone-box py-2 mb-0" style="padding: 15px !important;" onclick="document.getElementById('handout_file').click()">
                        <i class="bi bi-cloud-arrow-up text-pastel-blue display-6 mb-1 d-block" style="font-size: 1.8rem;"></i>
                        <h6 class="font-weight-bold text-dark small mb-0">Click or Drag & Drop File</h6>
                        <p class="text-muted small mb-0" style="font-size: 10px;">Max file size: 50MB</p>
                        <input type="file" id="handout_file" name="handout_file" class="d-none" onchange="uploadFileAjax(this)">
                    </div>
                </form>
            </div>
        </div>
        
        <!-- COLUMN 2: QUIZ BUILDER (Right Side - Expanded) -->
        <div class="col-lg-8 col-md-12 mb-4">
            <div class="tab-card h-100 d-flex flex-column" style="min-height: 560px; padding: 18px !important;">
                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                    <div>
                        <h5 class="font-weight-bold text-dark mb-0" style="font-size: 1rem;">
                            <i class="bi bi-patch-question-fill text-pastel-blue me-2"></i> Quiz Builder
                        </h5>
                        <p class="text-muted mb-0" style="font-size: 11px;">Configure parameters and build questions.</p>
                    </div>
                </div>

                <form id="quizSetupForm" class="d-flex flex-column flex-grow-1 h-100">
                    @csrf
                    <div class="row">
                        <div class="col-sm-3 mb-2">
                            <label class="form-label text-muted small font-weight-bold mb-1" style="font-size: 10px;">PASSING SCORE (%)</label>
                            <input type="number" id="quiz_passing_score" class="form-control obsidian-input" value="{{ $quiz ? $quiz->passing_score : 70 }}" min="1" max="100" style="font-size: 11px; padding: 4px 8px; height: auto;">
                        </div>
                        <div class="col-sm-3 mb-2">
                            <label class="form-label text-muted small font-weight-bold mb-1" style="font-size: 10px;">TIME LIMIT (MINS)</label>
                            <input type="number" id="quiz_time_limit" class="form-control obsidian-input" value="{{ $quiz ? $quiz->time_limit_minutes : 0 }}" min="0" placeholder="0=inf" style="font-size: 11px; padding: 4px 8px; height: auto;">
                        </div>
                         <div class="col-sm-6 mb-2">
                            <label class="form-label text-muted small font-weight-bold mb-1" style="font-size: 10px;">QUIZ TITLE</label>
                            <input type="text" id="quiz_title" class="form-control obsidian-input" value="{{ $quiz ? $quiz->title : 'Post-Training Assessment Quiz' }}" required style="font-size: 11px; padding: 4px 8px; height: auto;">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2" style="border-bottom: 1.5px solid #e2e8f0;">
                        <h6 class="font-weight-bold text-dark mb-0 small">
                            <i class="bi bi-list-check me-1 text-pastel-blue"></i> Question Bank (<span id="questionCountLbl">0</span>)
                        </h6>
                        <button type="button" class="btn btn-outline-pastel-blue btn-sm" style="font-size: 11px; padding: 3px 8px;" onclick="addQuestionCard()">
                            <i class="bi bi-plus-lg"></i> Add Question
                        </button>
                    </div>

                    <!-- Scrollable Questions Container to prevent card stretching -->
                    <div id="questionsContainerSetup" class="flex-grow-1 mb-3" style="max-height: calc(100vh - 380px); overflow-y: auto; padding-right: 5px;"></div>

                    <div class="text-end mt-auto pt-2 border-top">
                        <button type="button" class="btn btn-pastel-blue-solid btn-sm" onclick="saveQuizSetup()">
                            <i class="bi bi-check-circle-fill me-1"></i> Save Quiz Setup
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Load initial questions if quiz exists
        const quizQuestions = {!! json_encode($quiz ? $quiz->questions : []) !!};
        if (quizQuestions && quizQuestions.length > 0) {
            quizQuestions.forEach(q => addQuestionCard(q));
        } else {
            addQuestionCard();
        }
    });

    // Upload Handout File
    async function uploadFileAjax(input) {
        if (!input.files || !input.files[0]) return;
        const formData = new FormData();
        formData.append('handout_file', input.files[0]);

        try {
            const res = await fetch('{{ route("training.handouts.upload", $trs) }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await res.json();
            if (data.success) {
                alert('Handout uploaded successfully!');
                location.reload();
            } else {
                alert(data.message || 'Upload failed.');
            }
        } catch (err) {
            alert('Error uploading file.');
        }
    }

    // Delete Handout
    async function deleteHandout(id) {
        if (!confirm('Are you sure you want to delete this handout file?')) return;
        try {
            const res = await fetch(`/training/handouts/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (data.success) {
                document.getElementById(`handout_row_${id}`).remove();
            }
        } catch (err) {
            alert('Error deleting handout.');
        }
    }

    // Question Builder Logic
    let qCounter = 0;

    function buildAnswerRows(options, correctAnswers, qId, isMulti) {
        // correctAnswers: array of 0-based indices
        return options.map((opt, i) => {
            const label = String.fromCharCode(65 + i); // A, B, C…
            const isCorrect = correctAnswers.includes(i);
            const inputType = isMulti ? 'checkbox' : 'radio';
            const inputName = isMulti ? `q_correct_multi_${qId}[]` : `q_correct_radio_${qId}`;
            return `
                <div class="answer-row d-flex align-items-center gap-2 mb-1" data-index="${i}">
                    <span class="answer-num">${label}.</span>
                    <input type="${inputType}" name="${inputName}" value="${i}" class="q-correct-check flex-shrink-0" ${isCorrect ? 'checked' : ''} title="Mark as correct">
                    <input type="text" class="form-control obsidian-input q-option-text flex-grow-1" value="${escapeAttr(opt)}" placeholder="Option ${label}" style="font-size:11px; padding:3px 7px; height:auto;">
                    <button type="button" class="btn btn-link text-danger p-0" style="font-size:13px; line-height:1;" onclick="removeAnswerRow(this, ${qId})" title="Remove option">×</button>
                </div>`;
        }).join('');
    }

    function removeAnswerRow(btn, qId) {
        const row = btn.closest('.answer-row');
        const container = row.closest('.answers-container');
        if (container.querySelectorAll('.answer-row').length <= 2) {
            alert('At least 2 answer options are required.');
            return;
        }
        row.remove();
        reIndexAnswerRows(container, qId);
    }

    function reIndexAnswerRows(container, qId) {
        const isMulti = container.closest('.question-card-setup').querySelector('.q-type-toggle').checked;
        container.querySelectorAll('.answer-row').forEach((row, i) => {
            const label = String.fromCharCode(65 + i);
            row.dataset.index = i;
            row.querySelector('.answer-num').textContent = label + '.';
            row.querySelector('.q-correct-check').value = i;
            row.querySelector('.q-correct-check').type = isMulti ? 'checkbox' : 'radio';
            row.querySelector('.q-correct-check').name = isMulti ? `q_correct_multi_${qId}[]` : `q_correct_radio_${qId}`;
            row.querySelector('.q-option-text').placeholder = `Option ${label}`;
        });
    }

    function toggleQuestionType(toggle, qId) {
        const card = document.getElementById(`q_card_${qId}`);
        const isMulti = toggle.checked;
        const container = card.querySelector('.answers-container');
        const typeLabel = card.querySelector('.q-type-label');
        typeLabel.textContent = isMulti ? 'Multiple Answer' : 'Single Answer';
        // Swap input types
        container.querySelectorAll('.q-correct-check').forEach((inp, i) => {
            inp.type = isMulti ? 'checkbox' : 'radio';
            inp.name = isMulti ? `q_correct_multi_${qId}[]` : `q_correct_radio_${qId}`;
            if (!isMulti) inp.checked = false; // reset all when switching to radio
        });
        // Re-check first if switching to single
        if (!isMulti) {
            const first = container.querySelector('.q-correct-check');
            if (first) first.checked = true;
        }
    }

    function addAnswerRow(qId) {
        const card = document.getElementById(`q_card_${qId}`);
        const container = card.querySelector('.answers-container');
        const isMulti = card.querySelector('.q-type-toggle').checked;
        const count = container.querySelectorAll('.answer-row').length;
        if (count >= 8) { alert('Maximum 8 answer options allowed.'); return; }
        const label = String.fromCharCode(65 + count);
        const inputType = isMulti ? 'checkbox' : 'radio';
        const inputName = isMulti ? `q_correct_multi_${qId}[]` : `q_correct_radio_${qId}`;
        const row = document.createElement('div');
        row.className = 'answer-row d-flex align-items-center gap-2 mb-1';
        row.dataset.index = count;
        row.innerHTML = `
            <span class="answer-num">${label}.</span>
            <input type="${inputType}" name="${inputName}" value="${count}" class="q-correct-check flex-shrink-0" title="Mark as correct">
            <input type="text" class="form-control obsidian-input q-option-text flex-grow-1" value="" placeholder="Option ${label}" style="font-size:11px; padding:3px 7px; height:auto;">
            <button type="button" class="btn btn-link text-danger p-0" style="font-size:13px; line-height:1;" onclick="removeAnswerRow(this, ${qId})" title="Remove">×</button>
        `;
        container.appendChild(row);
    }

    function addQuestionCard(qData = null) {
        qCounter++;
        const qId = qCounter;

        const qText   = qData ? qData.question_text : '';
        const qPoints = qData ? qData.points : 10;
        const isMulti = qData ? (qData.is_multiple === true || qData.is_multiple === 1) : false;

        // Normalise correct_answer to an array of indices
        let correctArr = [];
        if (qData) {
            if (Array.isArray(qData.correct_answer)) {
                correctArr = qData.correct_answer.map(Number);
            } else if (qData.correct_answer !== null && qData.correct_answer !== undefined) {
                correctArr = [Number(qData.correct_answer)];
            }
        } else {
            correctArr = [0];
        }

        const options = (qData && qData.options && qData.options.length)
            ? qData.options
            : ['Option A', 'Option B', 'Option C', 'Option D'];

        const card = document.createElement('div');
        card.className = 'question-card-setup';
        card.id = `q_card_${qId}`;

        card.innerHTML = `
            <!-- Card Header -->
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge badge-pastel-blue font-weight-bold" style="font-size:10px;">Q #${qId}</span>
                <div class="d-flex align-items-center gap-2">
                    <!-- Multi-answer toggle -->
                    <div class="d-flex align-items-center gap-1" title="Enable for multiple correct answers (checkboxes)">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input q-type-toggle" type="checkbox" id="q_multi_${qId}" ${isMulti ? 'checked' : ''} onchange="toggleQuestionType(this, ${qId})" style="cursor:pointer;">
                            <label class="form-check-label q-type-label" for="q_multi_${qId}" style="font-size:10px; font-weight:700; color:#475569; cursor:pointer;">
                                ${isMulti ? 'Multiple Answer' : 'Single Answer'}
                            </label>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline-danger py-0 px-1" style="font-size:10px;" onclick="document.getElementById('q_card_${qId}').remove(); updateCount();">× Remove</button>
                </div>
            </div>

            <!-- Question Text -->
            <div class="mb-2">
                <input type="text" class="form-control obsidian-input q-text-input" value="${escapeAttr(qText)}" placeholder="Enter question text…" required style="font-size:11px; padding:4px 8px; height:auto;">
            </div>

            <!-- Answer Options with Numbered Labels -->
            <div class="mb-1">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="text-muted font-weight-bold mb-0" style="font-size:10px;">ANSWER OPTIONS <span class="text-pastel-blue">(✓ = Correct)</span></label>
                    <button type="button" class="btn btn-outline-pastel-blue py-0 px-1" style="font-size:10px;" onclick="addAnswerRow(${qId})">+ Add Option</button>
                </div>
                <div class="answers-container">
                    ${buildAnswerRows(options, correctArr, qId, isMulti)}
                </div>
            </div>

            <!-- Points -->
            <div class="d-flex align-items-center gap-2 mt-2 pt-1 border-top">
                <label class="text-muted font-weight-bold mb-0" style="font-size:10px; white-space:nowrap;">POINTS:</label>
                <input type="number" class="form-control obsidian-input q-points-input" value="${qPoints}" min="1" style="font-size:11px; padding:3px 7px; height:auto; max-width:65px;">
            </div>
        `;

        document.getElementById('questionsContainerSetup').appendChild(card);
        updateCount();
    }

    function updateCount() {
        document.getElementById('questionCountLbl').textContent = document.querySelectorAll('.question-card-setup').length;
    }

    function escapeAttr(str) {
        return String(str).replace(/"/g, '&quot;');
    }

    // Save Quiz Setup AJAX
    async function saveQuizSetup() {
        const title        = document.getElementById('quiz_title').value;
        const passingScore = document.getElementById('quiz_passing_score').value;
        const timeLimit    = document.getElementById('quiz_time_limit').value;

        const questions = [];
        document.querySelectorAll('.question-card-setup').forEach(card => {
            const qText   = card.querySelector('.q-text-input').value;
            const points  = card.querySelector('.q-points-input').value;
            const isMulti = card.querySelector('.q-type-toggle').checked;

            // Collect options (numbered text inputs)
            const optionEls = card.querySelectorAll('.q-option-text');
            const optionsArr = Array.from(optionEls).map(el => el.value.trim()).filter(v => v !== '');

            // Collect correct answers (checked inputs)
            const checkedEls = card.querySelectorAll('.q-correct-check:checked');
            const correctArr = Array.from(checkedEls).map(el => parseInt(el.value));

            // For single-answer, collapse to a single value string for backward compat
            const correctAnswer = isMulti ? correctArr : (correctArr.length ? String(correctArr[0]) : '0');

            if (qText.trim() !== '' && optionsArr.length >= 2) {
                questions.push({
                    question_text:  qText,
                    options:        optionsArr,
                    correct_answer: correctAnswer,
                    is_multiple:    isMulti,
                    points:         points
                });
            }
        });

        if (!questions.length) {
            alert('Please add at least one complete question to the quiz bank.');
            return;
        }

        try {
            const res = await fetch('/api/quiz/{{ $trs }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    title:              title,
                    passing_score:      passingScore,
                    time_limit_minutes: timeLimit,
                    questions:          questions
                })
            });

            const data = await res.json();
            if (data.success) {
                alert('Quiz assessment successfully saved!');
            } else {
                alert(data.message || 'Error saving quiz.');
            }
        } catch (err) {
            alert('Failed to save quiz data.');
        }
    }
</script>
@endsection
