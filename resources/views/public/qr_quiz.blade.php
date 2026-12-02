<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Online Quiz Assessment — {{ $quiz->title ?? $training->TName ?? 'AIN Medicare' }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --bg-page: #f1f5f9;
            --card-bg: #ffffff;
            --input-bg: #ffffff;
            --accent-blue: #1e40af; /* Corporate Blue */
            --accent-blue-glow: rgba(30, 64, 175, 0.15);
            --accent-red: #dc2626; /* Corporate Red */
            --accent-red-glow: rgba(220, 38, 38, 0.15);
            --text-main: #0f172a; /* Corporate Black */
            --text-muted: #4b5563; /* Slate/Gray */
            --border-color: #cbd5e1; /* Light gray */
            --success-green: #15803d; /* Dark Green */
            --danger-red: #dc2626; /* Corporate Red */
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background-color: var(--bg-page);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 12px;
        }

        .container {
            width: 100%;
            max-width: 480px;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
            transition: all 0.3s ease;
        }

        .header {
            text-align: center;
            margin-bottom: 16px;
            position: relative;
        }

        .logo-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: 60px;
            padding: 6px 20px;
            background: #ffffff;
            border: 2px solid var(--accent-blue);
            border-radius: 12px;
            margin-bottom: 8px;
            box-shadow: 0 4px 10px var(--accent-blue-glow);
        }

        .header h1 {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.01em;
            margin-bottom: 2px;
        }

        .header p {
            font-size: 0.75rem;
            color: var(--text-muted);
            line-height: 1.4;
            font-weight: 500;
        }

        .training-card {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 4px solid var(--accent-blue);
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 16px;
        }

        .training-card .trs-badge {
            display: inline-block;
            font-size: 9px;
            font-weight: 800;
            background: #dbeafe;
            color: #1e40af;
            padding: 2px 6px;
            border-radius: 4px;
            margin-bottom: 4px;
            letter-spacing: 0.5px;
        }

        .training-card .title {
            font-size: 0.85rem;
            font-weight: 700;
            color: #004085;
            margin-bottom: 2px;
        }

        .training-card .meta {
            font-size: 0.7rem;
            color: #004085;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-group label {
            display: block;
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .input-control {
            width: 100%;
            background: #ffffff;
            border: 1.5px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 0.875rem;
            color: var(--text-main);
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .input-control:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px var(--accent-blue-glow);
        }

        .btn-action {
            width: 100%;
            background: #ffffff;
            border: 2px solid var(--accent-blue);
            color: var(--accent-blue);
            padding: 10px 16px;
            font-size: 0.825rem;
            font-weight: 800;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-action:hover, .btn-action:focus {
            background: var(--accent-blue);
            color: #ffffff;
            box-shadow: 0 4px 12px var(--accent-blue-glow);
        }

        .btn-action:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            box-shadow: none !important;
        }

        .alert-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Quiz Engine Styling */
        .question-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }

        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .q-number {
            font-size: 10px;
            font-weight: 800;
            background: #f1f5f9;
            color: #475569;
            padding: 2px 6px;
            border-radius: 4px;
        }

        .q-text {
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--text-main);
            line-height: 1.4;
            margin-bottom: 10px;
        }

        .option-item {
            background: #f8fafc;
            border: 1.5px solid var(--border-color);
            border-radius: 8px;
            padding: 8px 12px;
            margin-bottom: 8px;
            cursor: pointer;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            transition: all 0.2s ease;
        }

        .option-item:hover {
            border-color: var(--accent-blue);
            background: #eff6ff;
        }

        .option-item.selected {
            background: #eff6ff;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 2px var(--accent-blue-glow);
        }

        .option-item.selected .radio-circle {
            background: var(--accent-blue);
            border-color: var(--accent-blue);
        }

        .checkbox-box {
            width: 18px;
            height: 18px;
            border-radius: 4px;
            border: 2px solid var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            background: #ffffff;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .checkbox-box i {
            font-size: 9px;
            color: #ffffff;
            display: none;
        }

        .option-item.selected .checkbox-box {
            background: var(--accent-blue);
            border-color: var(--accent-blue);
        }

        .option-item.selected .checkbox-box i {
            display: block;
        }

        .radio-circle {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 2px solid var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            background: #ffffff;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .radio-circle i {
            font-size: 9px;
            color: #ffffff;
            display: none;
        }

        .option-item.selected .radio-circle i {
            display: block;
        }

        .option-text {
            font-size: 0.8rem;
            color: var(--text-main);
            font-weight: 600;
            line-height: 1.4;
        }

        .timer-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f1f5f9;
            border: 1px solid var(--border-color);
            padding: 8px 12px;
            border-radius: 6px;
            margin-bottom: 12px;
            font-size: 0.75rem;
            font-weight: 700;
            color: #334155;
        }

        #lblTimer {
            color: var(--accent-red);
        }

        .score-modal {
            text-align: center;
            padding: 8px 0;
        }

        .score-badge {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            border: 3px solid transparent;
        }

        .score-badge.passed {
            background: #ecfdf5;
            border-color: var(--success-green);
            color: #047857;
        }

        .score-badge.failed {
            background: #fef2f2;
            border-color: var(--danger-red);
            color: #b91c1c;
        }

        .score-badge .val {
            font-size: 1.4rem;
            line-height: 1;
        }

        .score-badge .pct {
            font-size: 0.7rem;
        }

        .hidden {
            display: none !important;
        }
    </style>
</head>
<body>

    <div class="container">
        <!-- Top Corporate Portal Header (AIN MEDICARE SDN. BHD.) -->
        <div class="corporate-portal-header" style="text-align: center; margin-top: 0 !important; margin-bottom: 12px !important; padding: 0;">
            <div style="margin-bottom: 3px;">
                <img src="{{ asset('Logo_Ain_Baru.png') }}" alt="AIN MEDICARE SDN. BHD." style="max-height: 44px; width: auto; display: inline-block;">
            </div>
            <div style="font-size: 12pt; font-weight: 900; color: #004085; text-transform: uppercase; letter-spacing: 0.5px; line-height: 1.2;">
                AIN MEDICARE SDN. BHD.
            </div>
            <div style="font-size: 8.5pt; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px;">
                Administration &amp; Human Resource Division
            </div>
        </div>

        <!-- Quiz Card Header with Circular TND Logo -->
        <div class="header" style="text-align: center; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 16px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);">
            <div style="margin-bottom: 8px;">
                <img src="{{ asset('TND_logo.jpg') }}" alt="TND Logo" style="width: 58px; height: 58px; border-radius: 50%; clip-path: circle(50%); object-fit: cover; box-shadow: 0 3px 8px rgba(0,40,133,0.18); border: 2.5px solid #ffffff; display: inline-block;">
            </div>
            <div style="font-size: 9.5pt; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 4px;">
                Training And Development Department
            </div>
            <h1 style="font-size: 1.15rem; font-weight: 900; color: #004085; text-transform: uppercase; line-height: 1.35; margin-bottom: 6px;">
                Online Quiz Assessment
            </h1>
            <div>
                <span style="display: inline-block; background: #e0f2fe; color: #004085; border: 1px solid #bae6fd; font-size: 7.5pt; font-weight: 800; padding: 2px 12px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.5px;">
                    ONLINE MOBILE EVALUATION PORTAL
                </span>
            </div>
        </div>

        @if(!empty($errorMessage))
            <div class="alert-box">
                <i class="fa-solid fa-circle-exclamation fs-5"></i>
                <div>{{ $errorMessage }}</div>
            </div>
        @endif

        @if($training)
            <div class="training-card">
                <span class="trs-badge">TRS: {{ $trs }}</span>
                <div class="title">{{ $quiz->title ?? $training->TName ?? 'Training Quiz' }}</div>
                <div class="meta">
                    <i class="fa-regular fa-calendar me-1"></i> Date: {{ \Carbon\Carbon::parse($training->TSDate)->format('d/m/Y') }}
                    @if($quiz)
                        &nbsp;|&nbsp; <i class="fa-solid fa-list-check me-1"></i> Questions: {{ $quiz->questions_count }}
                    @endif
                </div>
            </div>
        @endif

        <!-- STEP 1: VERIFICATION FORM -->
        <div id="step-verify" class="{{ !empty($errorMessage) ? 'hidden' : '' }}">
            <form id="verifyForm">
                <input type="hidden" name="trs" value="{{ $trs }}">
                <div class="form-group">
                    <label for="emp_no"><i class="fa-solid fa-id-card me-1"></i> Employee Number (EmpNo)</label>
                    <input type="text" id="emp_no" name="emp_no" class="input-control" placeholder="e.g. A1234 or 01234" required autocomplete="off">
                </div>

                <div id="verifyError" class="alert-box hidden"></div>

                <button type="submit" id="btnVerify" class="btn-action">
                    <i class="fa-solid fa-user-check"></i> Verify & Start Quiz
                </button>
            </form>
        </div>

        <!-- STEP 2: QUIZ TAKING ENGINE -->
        <div id="step-quiz" class="hidden">
            <div class="timer-bar">
                <span><i class="fa-solid fa-user me-1"></i> <span id="lblEmpName"></span></span>
                <span id="lblTimer" class="text-warning"><i class="fa-regular fa-clock me-1"></i> Ready</span>
            </div>

            <div id="questionsContainer"></div>

            <button type="button" id="btnSubmitQuiz" class="btn-action" style="background: var(--accent-blue); color: #ffffff; font-weight: bold;">
                <i class="fa-solid fa-square-poll-vertical me-1"></i> View Result
            </button>
        </div>

        <!-- STEP 3: RESULT SCREEN -->
        <div id="step-result" class="hidden">
            <div class="score-modal">
                <div id="scoreBadge" class="score-badge">
                    <span id="lblScorePct" class="val">0%</span>
                    <span class="pct">SCORE</span>
                </div>

                <h2 id="lblResultStatus" style="font-weight: 800; margin-bottom: 6px; color: var(--text-main);">PASSED</h2>
                <p id="lblResultMessage" style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 20px;"></p>

                <div style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: 10px; padding: 14px; text-align: left; font-size: 0.8rem; margin-bottom: 20px;">
                    <div id="syncStatusRow" style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                        <span style="color: var(--text-muted); font-weight: 600;">Status:</span>
                        <span id="lblSyncStatus" style="color: var(--accent-blue); font-weight: 700;"><i class="fa-solid fa-clock-rotate-left"></i> Trial Assessment</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                        <span style="color: var(--text-muted); font-weight: 600;">Score Breakdown:</span>
                        <span id="lblScoreString" style="font-weight: 700; color: var(--text-main);"></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-muted); font-weight: 600;">Quiz Trial Balance:</span>
                        <span id="lblRetakeBalance" style="font-weight: 700; color: var(--accent-blue);">1 of 5 (4 Remaining)</span>
                    </div>
                </div>

                <!-- Review Section (See Correct Answer) -->
                <div id="reviewContainer" class="hidden" style="text-align: left; margin-bottom: 20px; max-height: 250px; overflow-y: auto; border: 1px solid var(--border-color); border-radius: 10px; padding: 12px; background: #f8fafc;">
                    <h4 style="font-size: 0.85rem; font-weight: 800; margin-bottom: 10px; border-bottom: 1px solid var(--border-color); padding-bottom: 6px; color: var(--accent-blue);">
                        <i class="fa-solid fa-file-invoice"></i> Assessment Review
                    </h4>
                    <div id="reviewQuestions"></div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <button type="button" id="btnSeeCorrectAnswer" class="btn-action">
                        <i class="fa-solid fa-eye me-1"></i> See Correct Answer
                    </button>
                    <button type="button" id="btnRetakeQuiz" class="btn-action">
                        <i class="fa-solid fa-rotate-right me-1"></i> Retry Quiz (<span id="lblRetakeRemaining">4</span> Remaining)
                    </button>
                    <button type="button" id="btnFinalSubmit" class="btn-action" style="background: #16a34a; color: white; border-color: #16a34a; font-weight: bold;">
                        <i class="fa-solid fa-circle-check me-1"></i> Submit Final Assessment
                    </button>
                    <button type="button" id="btnDoneExit" class="btn-action hidden" onclick="window.location.reload()">
                        <i class="fa-solid fa-check me-1"></i> Done / Exit
                    </button>
                </div>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const verifyForm = document.getElementById('verifyForm');
            const btnVerify = document.getElementById('btnVerify');
            const verifyError = document.getElementById('verifyError');

            const stepVerify = document.getElementById('step-verify');
            const stepQuiz = document.getElementById('step-quiz');
            const stepResult = document.getElementById('step-result');

            const questionsContainer = document.getElementById('questionsContainer');
            const btnSubmitQuiz = document.getElementById('btnSubmitQuiz');

            const btnSeeCorrectAnswer = document.getElementById('btnSeeCorrectAnswer');
            const btnRetakeQuiz = document.getElementById('btnRetakeQuiz');
            const btnFinalSubmit = document.getElementById('btnFinalSubmit');
            const btnDoneExit = document.getElementById('btnDoneExit');
            const reviewContainer = document.getElementById('reviewContainer');

            let currentQuizId = null;
            let currentEmpNo = '';
            let userAnswers = {};
            let loadedQuestionsList = [];
            let lastDetailedResults = null;

            // 1. Employee Verification
            if (verifyForm) {
                verifyForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    verifyError.classList.add('hidden');
                    btnVerify.disabled = true;
                    btnVerify.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin me-2"></i> Verifying Employee...';

                    const formData = new FormData(verifyForm);

                    try {
                        const res = await fetch('{{ url('/public/quiz/verify') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: formData
                        });

                        const data = await res.json();

                        if (!data.success) {
                            verifyError.textContent = data.message;
                            verifyError.classList.remove('hidden');
                            btnVerify.disabled = false;
                            btnVerify.innerHTML = '<i class="fa-solid fa-user-check"></i> Verify & Start Quiz';
                            return;
                        }

                        if (data.code === 'ALREADY_FINALIZED') {
                            stepVerify.classList.add('hidden');
                            stepResult.classList.remove('hidden');
                            document.getElementById('lblScorePct').textContent = data.score + '%';
                            document.getElementById('scoreBadge').className = 'score-badge ' + (data.score >= data.passing_score ? 'passed' : 'failed');
                            document.getElementById('lblResultStatus').textContent = 'FINALIZED';
                            document.getElementById('lblResultMessage').textContent = data.message;
                            document.getElementById('lblScoreString').textContent = data.score_string;
                            document.getElementById('lblRetakeBalance').textContent = '0 / 5 (Finalized)';
                            document.getElementById('lblSyncStatus').innerHTML = '<i class="fa-solid fa-lock"></i> Locked & Synced';
                            
                            btnRetakeQuiz.classList.add('hidden');
                            btnFinalSubmit.classList.add('hidden');
                            btnDoneExit.classList.remove('hidden');
                            
                            if (data.detailed_results) {
                                lastDetailedResults = data.detailed_results;
                                btnSeeCorrectAnswer.classList.remove('hidden');
                                await loadQuestionsSilent(data.quiz_id, data.detailed_results);
                            } else {
                                btnSeeCorrectAnswer.classList.add('hidden');
                            }
                            return;
                        }

                        if (data.code === 'MAX_ATTEMPTS_REACHED_VIEW') {
                            stepVerify.classList.add('hidden');
                            stepResult.classList.remove('hidden');
                            document.getElementById('lblScorePct').textContent = data.score + '%';
                            document.getElementById('scoreBadge').className = 'score-badge ' + (data.score >= data.passing_score ? 'passed' : 'failed');
                            document.getElementById('lblResultStatus').textContent = 'MAX REACHED';
                            document.getElementById('lblResultMessage').textContent = data.message;
                            document.getElementById('lblScoreString').textContent = data.score_string;
                            document.getElementById('lblRetakeBalance').textContent = '0 / 5 (No Attempts Left)';
                            
                            btnRetakeQuiz.classList.add('hidden');
                            btnFinalSubmit.classList.remove('hidden');
                            btnDoneExit.classList.add('hidden');
                            
                            if (data.detailed_results) {
                                lastDetailedResults = data.detailed_results;
                                btnSeeCorrectAnswer.classList.remove('hidden');
                                await loadQuestionsSilent(data.quiz_id, data.detailed_results);
                            } else {
                                btnSeeCorrectAnswer.classList.add('hidden');
                            }
                            return;
                        }

                        if (data.already_passed) {
                            stepVerify.classList.add('hidden');
                            stepResult.classList.remove('hidden');
                            document.getElementById('lblScorePct').textContent = data.score + '%';
                            document.getElementById('scoreBadge').className = 'score-badge passed';
                            document.getElementById('lblResultStatus').textContent = 'ALREADY PASSED';
                            document.getElementById('lblResultMessage').textContent = data.message;
                            document.getElementById('lblScoreString').textContent = data.score + '%';
                            
                            btnRetakeQuiz.classList.add('hidden');
                            btnFinalSubmit.classList.add('hidden');
                            btnDoneExit.classList.remove('hidden');
                            return;
                        }

                        // Success! Load Quiz
                        currentQuizId = data.quiz_id;
                        currentEmpNo = data.emp_no;
                        document.getElementById('lblEmpName').textContent = data.name + ' (' + data.emp_no + ')';

                        loadQuestions(currentQuizId);

                    } catch (err) {
                        verifyError.textContent = 'Server error during verification. Please try again.';
                        verifyError.classList.remove('hidden');
                        btnVerify.disabled = false;
                        btnVerify.innerHTML = '<i class="fa-solid fa-user-check"></i> Verify & Start Quiz';
                    }
                });
            }

            // Helper to fetch questions in background for review screen
            async function loadQuestionsSilent(quizId, detailedResults) {
                try {
                    const res = await fetch(`/public/quiz/questions?quiz_id=${quizId}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.success && data.questions) {
                        loadedQuestionsList = data.questions;
                    }
                } catch (err) {}
            }

            // 2. Load Questions
            async function loadQuestions(quizId) {
                try {
                    const res = await fetch(`/public/quiz/questions?quiz_id=${quizId}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();

                    if (!data.success || !data.questions.length) {
                        Swal.fire({ text: 'Failed to load quiz questions.', icon: 'error', confirmButtonColor: '#1e40af' });
                        return;
                    }

                    loadedQuestionsList = data.questions;
                    renderQuestions(data.questions);

                    stepVerify.classList.add('hidden');
                    stepQuiz.classList.remove('hidden');

                } catch (err) {
                    Swal.fire({ text: 'Error loading questions.', icon: 'error', confirmButtonColor: '#1e40af' });
                }
            }

            // 3. Render Questions
            function renderQuestions(questions) {
                questionsContainer.innerHTML = '';
                questions.forEach((q, idx) => {
                    const card = document.createElement('div');
                    card.className = 'question-card';

                    const isMultiple = (q.question_type === 'MULTIPLE');

                    let optionsHtml = '';
                    if (q.options && Array.isArray(q.options)) {
                        q.options.forEach((optText, optIdx) => {
                            if (isMultiple) {
                                optionsHtml += `
                                    <div class="option-item" onclick="selectOption(${q.id}, '${optIdx}', this, true)">
                                        <div class="checkbox-box"><i class="fa-solid fa-check"></i></div>
                                        <div class="option-text">${escapeHtml(optText)}</div>
                                    </div>
                                `;
                            } else {
                                optionsHtml += `
                                    <div class="option-item" onclick="selectOption(${q.id}, '${optIdx}', this, false)">
                                        <div class="radio-circle"><i class="fa-solid fa-check"></i></div>
                                        <div class="option-text">${escapeHtml(optText)}</div>
                                    </div>
                                `;
                            }
                        });
                    }

                    const typeBadge = isMultiple 
                        ? `<span class="badge bg-primary text-white" style="font-size: 8px; padding: 2px 5px; margin-right: 6px; border-radius: 3px; font-weight: bold;">MULTIPLE CHOICE</span>`
                        : '';

                    card.innerHTML = `
                        <div class="question-header">
                            <span class="q-number">QUESTION ${idx + 1} OF ${questions.length}</span>
                            <div class="d-flex align-items-center">
                                ${typeBadge}
                                <span style="font-size: 10px; color: var(--text-muted); font-weight: 700;">${q.points} pt(s)</span>
                            </div>
                        </div>
                        <div class="q-text">${escapeHtml(q.question_text)}</div>
                        <div class="options-group">${optionsHtml}</div>
                    `;

                    questionsContainer.appendChild(card);
                });
            }

            window.selectOption = function(qId, val, elem, isMultiple) {
                if (isMultiple) {
                    elem.classList.toggle('selected');
                    const parent = elem.closest('.options-group');
                    const selectedIdxs = [];
                    parent.querySelectorAll('.option-item').forEach((item, optIdx) => {
                        if (item.classList.contains('selected')) {
                            selectedIdxs.push(optIdx);
                        }
                    });
                    userAnswers[qId] = selectedIdxs; // Send array of numbers, e.g. [0, 2]
                } else {
                    const parent = elem.closest('.options-group');
                    parent.querySelectorAll('.option-item').forEach(el => el.classList.remove('selected'));
                    elem.classList.add('selected');
                    userAnswers[qId] = val; // Send single index string, e.g. '1'
                }
            };

            function escapeHtml(str) {
                return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }

            // 4. View Result / Submit Trial Quiz
            btnSubmitQuiz.addEventListener('click', async function() {
                btnSubmitQuiz.disabled = true;
                btnSubmitQuiz.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin me-2"></i> Grading Trial Assessment...';

                try {
                    const res = await fetch('{{ url('/public/quiz/submit') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            trs: '{{ $trs }}',
                            emp_no: currentEmpNo,
                            quiz_id: currentQuizId,
                            answers: userAnswers
                        })
                    });

                    const data = await res.json();

                    if (!data.success) {
                        Swal.fire({ text: data.message || 'Error grading trial quiz.', icon: 'error', confirmButtonColor: '#1e40af' });
                        btnSubmitQuiz.disabled = false;
                        btnSubmitQuiz.innerHTML = '<i class="fa-solid fa-square-poll-vertical me-1"></i> View Result';
                        return;
                    }

                    stepQuiz.classList.add('hidden');
                    stepResult.classList.remove('hidden');

                    document.getElementById('lblScorePct').textContent = data.percentage + '%';
                    const scoreBadge = document.getElementById('scoreBadge');
                    scoreBadge.className = 'score-badge ' + (data.status === 'PASSED' ? 'passed' : 'failed');

                    document.getElementById('lblResultStatus').textContent = data.status;
                    document.getElementById('lblResultMessage').textContent = data.message;
                    document.getElementById('lblScoreString').textContent = data.score_string;

                    // Update retake balance count (Max 5 attempts)
                    const attemptsCount = data.attempts_count || 1;
                    const attemptsRemaining = Math.max(0, 5 - attemptsCount);
                    document.getElementById('lblRetakeBalance').textContent = `Trial ${attemptsCount} of 5 (${attemptsRemaining} Remaining)`;
                    
                    const lblRetakeRemainingSpan = document.getElementById('lblRetakeRemaining');
                    if (lblRetakeRemainingSpan) {
                        lblRetakeRemainingSpan.textContent = attemptsRemaining;
                    }

                    // Save detailed results for "See Correct Answer"
                    lastDetailedResults = data.detailed_results;
                    reviewContainer.classList.add('hidden'); // hidden initially until clicked

                    // Setup buttons based on attempt count
                    if (attemptsRemaining <= 0) {
                        btnRetakeQuiz.classList.add('hidden');
                        btnFinalSubmit.classList.remove('hidden');
                        btnDoneExit.classList.add('hidden');
                    } else {
                        btnRetakeQuiz.classList.remove('hidden');
                        btnFinalSubmit.classList.remove('hidden');
                        btnDoneExit.classList.add('hidden');
                    }

                    // Reset button states
                    btnSubmitQuiz.disabled = false;
                    btnSubmitQuiz.innerHTML = '<i class="fa-solid fa-square-poll-vertical me-1"></i> View Result';

                } catch (err) {
                    Swal.fire({ text: 'Submission error. Please check your network connection.', icon: 'error', confirmButtonColor: '#1e40af' });
                    btnSubmitQuiz.disabled = false;
                    btnSubmitQuiz.innerHTML = '<i class="fa-solid fa-square-poll-vertical me-1"></i> View Result';
                }
            });

            // 5. Action: See Correct Answer
            btnSeeCorrectAnswer.addEventListener('click', function() {
                if (!lastDetailedResults) {
                    Swal.fire({ text: 'No assessment details to review.', icon: 'warning', confirmButtonColor: '#1e40af' });
                    return;
                }
                
                if (!reviewContainer.classList.contains('hidden')) {
                    reviewContainer.classList.add('hidden');
                    return;
                }

                // Render review contents
                const reviewQuestions = document.getElementById('reviewQuestions');
                reviewQuestions.innerHTML = '';

                lastDetailedResults.forEach((r, idx) => {
                    const qObj = loadedQuestionsList.find(item => item.id == r.question_id);
                    const options = qObj ? qObj.options : [];
                    
                    const qDiv = document.createElement('div');
                    qDiv.style.marginBottom = '12px';
                    qDiv.style.fontSize = '0.75rem';
                    qDiv.style.borderBottom = '1px dashed var(--border-color)';
                    qDiv.style.paddingBottom = '8px';
                    
                    let selectedText = 'No Answer';
                    if (r.selected !== null) {
                        try {
                            const parsed = JSON.parse(r.selected);
                            if (Array.isArray(parsed)) {
                                selectedText = parsed.map(optIdx => options[optIdx] || optIdx).join(', ');
                            } else {
                                selectedText = options[r.selected] !== undefined ? options[r.selected] : r.selected;
                            }
                        } catch (e) {
                            selectedText = options[r.selected] !== undefined ? options[r.selected] : r.selected;
                        }
                    }

                    let correctText = '';
                    if (r.correct !== null) {
                        try {
                            const parsed = JSON.parse(r.correct);
                            if (Array.isArray(parsed)) {
                                correctText = parsed.map(optIdx => options[optIdx] || optIdx).join(', ');
                            } else {
                                correctText = options[r.correct] !== undefined ? options[r.correct] : r.correct;
                            }
                        } catch (e) {
                            correctText = options[r.correct] !== undefined ? options[r.correct] : r.correct;
                        }
                    }
                    
                    qDiv.innerHTML = `
                        <div style="font-weight: 700; margin-bottom: 4px; color: var(--text-main);">
                            ${idx + 1}. ${escapeHtml(r.question)}
                        </div>
                        <div style="margin-left: 8px; color: ${r.is_correct ? 'var(--success-green)' : 'var(--danger-red)'}; font-weight: 600;">
                            Your Answer: ${escapeHtml(selectedText)} ${r.is_correct ? '<i class="fa-solid fa-circle-check"></i>' : '<i class="fa-solid fa-circle-xmark"></i>'}
                        </div>
                        ${!r.is_correct ? `
                        <div style="margin-left: 8px; color: var(--accent-blue); font-weight: 600;">
                            Correct Answer: ${escapeHtml(correctText)}
                        </div>
                        ` : ''}
                    `;
                    reviewQuestions.appendChild(qDiv);
                });

                reviewContainer.classList.remove('hidden');
            });

            // 6. Action: Re-take Quiz
            btnRetakeQuiz.addEventListener('click', function() {
                userAnswers = {};
                // Reset selected options in DOM
                document.querySelectorAll('.option-item').forEach(el => el.classList.remove('selected'));
                reviewContainer.classList.add('hidden');
                
                stepResult.classList.add('hidden');
                stepQuiz.classList.remove('hidden');
            });

            // 7. Action: Final Submit
            btnFinalSubmit.addEventListener('click', function() {
                Swal.fire({
                    title: 'Finalize Assessment?',
                    text: 'Are you sure you want to finalize and lock this quiz assessment? You will not be able to retake it.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#1e40af',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, Finalize!'
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        btnFinalSubmit.disabled = true;
                        btnFinalSubmit.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin me-2"></i> Finalizing...';

                        try {
                            const res = await fetch('{{ url('/public/quiz/finalize') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({
                                    trs: '{{ $trs }}',
                                    emp_no: currentEmpNo || '{{ $emp_no ?? "" }}' || document.getElementById('emp_no').value,
                                    quiz_id: currentQuizId
                                })
                            });

                            const data = await res.json();
                            if (data.success) {
                                Swal.fire({ text: 'Assessment finalized and locked successfully!', icon: 'success', confirmButtonColor: '#1e40af' });
                                document.getElementById('lblRetakeBalance').textContent = '0 / 5 (Finalized)';
                                document.getElementById('lblSyncStatus').innerHTML = '<i class="fa-solid fa-lock"></i> Locked & Synced';
                                document.getElementById('lblResultStatus').textContent = 'FINALIZED';

                                // Lock buttons
                                btnRetakeQuiz.classList.add('hidden');
                                btnFinalSubmit.classList.add('hidden');
                                btnDoneExit.classList.remove('hidden');
                            } else {
                                Swal.fire({ text: data.message || 'Error finalizing quiz.', icon: 'error', confirmButtonColor: '#1e40af' });
                                btnFinalSubmit.disabled = false;
                                btnFinalSubmit.innerHTML = '<i class="fa-solid fa-circle-check"></i> Final Submit';
                            }
                        } catch (err) {
                            Swal.fire({ text: 'Error during finalization. Please check your network.', icon: 'error', confirmButtonColor: '#1e40af' });
                            btnFinalSubmit.disabled = false;
                            btnFinalSubmit.innerHTML = '<i class="fa-solid fa-circle-check"></i> Final Submit';
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>
