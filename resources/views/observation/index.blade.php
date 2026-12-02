<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Job Observation Evaluation — AIN Training</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --bg-page:         #f1f5f9;
            --card-bg:         #ffffff;
            --accent-blue:     #1e40af;
            --accent-blue-lt:  #eff6ff;
            --accent-blue-glow:rgba(30,64,175,0.15);
            --accent-red:      #dc2626;
            --accent-red-lt:   #fef2f2;
            --accent-red-glow: rgba(220,38,38,0.15);
            --accent-green:    #15803d;
            --accent-green-lt: #f0fdf4;
            --accent-amber:    #d97706;
            --accent-amber-lt: #fffbeb;
            --text-main:       #0f172a;
            --text-muted:      #4b5563;
            --border:          #cbd5e1;
            --border-focus:    #1e40af;
            --radius:          10px;
            --compliant-bg:    #f0fdf4;
            --compliant-border:#16a34a;
            --noncompliant-bg: #fef2f2;
            --noncompliant-border: #dc2626;
            --notobs-bg:       #f8fafc;
            --notobs-border:   #94a3b8;
        }

        *, *::before, *::after {
            box-sizing: border-box; margin: 0; padding: 0;
            font-family: 'Inter', system-ui, sans-serif;
            -webkit-tap-highlight-color: transparent;
        }

        html { scroll-behavior: smooth; }

        body {
            background: var(--bg-page);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 12px 10px 60px;
        }

        /* ── Master Container ── */
        .portal-wrap {
            width: 100%;
            max-width: 560px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        /* ── Cards ── */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 16px;
            box-shadow: 0 2px 10px rgba(15,23,42,0.05);
        }

        /* ── Header ── */
        .header {
            text-align: center;
            padding: 20px 16px;
        }

        .logo-badge {
            display: inline-flex; align-items: center; justify-content: center;
            width: 52px; height: 52px;
            background: linear-gradient(135deg, #eff6ff, #fff);
            border: 2px solid var(--accent-blue);
            border-radius: 14px;
            color: var(--accent-blue);
            font-size: 22px;
            margin-bottom: 10px;
            box-shadow: 0 4px 12px var(--accent-blue-glow);
        }

        .header h1 {
            font-size: 1.15rem; font-weight: 800; color: var(--text-main);
            letter-spacing: -0.02em; line-height: 1.3;
        }
        .header p {
            font-size: 0.72rem; color: var(--text-muted); margin-top: 4px;
            font-weight: 500; line-height: 1.5;
        }

        /* ── Section Title ── */
        .section-label {
            font-size: 0.68rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.07em; color: var(--text-muted); margin-bottom: 10px;
        }

        /* ── Info Pill Row ── */
        .info-row {
            display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px;
        }
        .info-pill {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 0.75rem; font-weight: 600;
            background: var(--accent-blue-lt); color: var(--accent-blue);
            border: 1px solid #bfdbfe; border-radius: 20px;
            padding: 4px 10px;
        }
        .info-pill i { font-size: 0.65rem; }

        /* ── Form Fields ── */
        .form-group { margin-bottom: 14px; }
        .form-group label {
            display: block; font-size: 0.75rem; font-weight: 600;
            color: var(--text-main); margin-bottom: 5px;
        }
        .form-group label span.req { color: var(--accent-red); margin-left: 2px; }
        .form-control {
            width: 100%; padding: 10px 12px;
            font-size: 0.85rem; font-weight: 500;
            border: 1.5px solid var(--border); border-radius: 8px;
            background: #fff; color: var(--text-main);
            transition: border-color .2s, box-shadow .2s;
            outline: none;
        }
        .form-control:focus {
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px var(--accent-blue-glow);
        }
        .form-control::placeholder { color: #9ca3af; font-weight: 400; }

        /* ── Verify Button ── */
        .btn-verify {
            width: 100%; padding: 13px;
            background: linear-gradient(135deg, #004085, #002752);
            color: #fff; font-size: 0.9rem; font-weight: 700;
            border: none; border-radius: 8px; cursor: pointer;
            box-shadow: 0 4px 14px var(--accent-blue-glow);
            transition: transform .15s, box-shadow .15s, opacity .2s;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-verify:active { transform: scale(0.98); opacity: .9; }

        /* ── Session Info Card (revealed after verify) ── */
        .session-card {
            background: var(--accent-blue-lt);
            border: 1px solid #bfdbfe;
            border-left: 4px solid var(--accent-blue);
            border-radius: 8px; padding: 12px;
        }
        .session-card .trs-badge {
            display: inline-block; font-size: 9px; font-weight: 800;
            background: #eff6ff; color: #004085;
            padding: 2px 7px; border-radius: 4px;
            margin-bottom: 4px; letter-spacing: 0.5px;
        }
        .session-card .title {
            font-size: 0.88rem; font-weight: 700; color: #004085; margin-bottom: 2px;
        }
        .session-card .meta {
            font-size: 0.72rem; color: #004085; font-weight: 500;
        }

        .people-row {
            display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 8px;
        }
        .person-card {
            background: #fff; border: 1px solid #dbeafe;
            border-radius: 8px; padding: 10px; text-align: center;
        }
        .person-card .role-tag {
            font-size: 0.65rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.06em; color: var(--text-muted); margin-bottom: 4px;
        }
        .person-card .emp-no {
            font-size: 0.8rem; font-weight: 800; color: var(--accent-blue);
        }
        .person-card .emp-name {
            font-size: 0.75rem; font-weight: 500; color: var(--text-main);
            margin-top: 2px;
        }

        /* ── Progress Bar ── */
        .progress-track {
            background: #e2e8f0; border-radius: 10px; height: 6px; overflow: hidden;
            margin-bottom: 6px;
        }
        .progress-fill {
            height: 100%; border-radius: 10px;
            background: linear-gradient(90deg, #004085, #002752);
            transition: width .4s ease;
        }
        .progress-label {
            font-size: 0.7rem; font-weight: 600; color: var(--text-muted);
            display: flex; justify-content: space-between;
        }
        .progress-label .cnt { color: var(--accent-blue); font-weight: 700; }

        /* ── Checklist Items ── */
        .checklist-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 12px;
        }
        .filter-tabs {
            display: flex; gap: 4px;
        }
        .filter-tab {
            font-size: 0.65rem; font-weight: 700;
            padding: 3px 8px; border-radius: 20px; cursor: pointer;
            border: 1px solid var(--border); background: #f8fafc;
            color: var(--text-muted); transition: all .15s;
        }
        .filter-tab.active { background: var(--accent-blue); color: #fff; border-color: var(--accent-blue); }

        .checklist-items { display: flex; flex-direction: column; gap: 10px; }

        .checklist-item {
            border: 1.5px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
            transition: border-color .2s, box-shadow .2s;
        }
        .checklist-item.is-compliant    { border-color: var(--compliant-border); }
        .checklist-item.is-noncompliant { border-color: var(--noncompliant-border); }
        .checklist-item.is-notobserved  { border-color: var(--notobs-border); }

        .item-header {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 12px; cursor: pointer;
        }
        .item-number {
            min-width: 24px; height: 24px;
            background: #e2e8f0; border-radius: 6px;
            font-size: 0.72rem; font-weight: 700; color: var(--text-muted);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; margin-top: 1px;
        }
        .checklist-item.is-compliant    .item-number { background: #dcfce7; color: var(--accent-green); }
        .checklist-item.is-noncompliant .item-number { background: #fee2e2; color: var(--accent-red); }

        .item-text { flex: 1; }
        .item-task {
            font-size: 0.82rem; font-weight: 600; color: var(--text-main); line-height: 1.4;
        }
        .item-criteria {
            font-size: 0.7rem; color: var(--text-muted); margin-top: 3px; line-height: 1.4;
            font-style: italic;
        }

        .item-status-icon {
            font-size: 1.1rem; flex-shrink: 0; margin-top: 2px;
        }
        .icon-compliant    { color: var(--accent-green); }
        .icon-noncompliant { color: var(--accent-red); }
        .icon-notobserved  { color: #94a3b8; }

        .item-controls {
            padding: 0 12px 12px;
            display: none;
            animation: slideDown .2s ease;
        }
        .item-controls.visible { display: block; }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-4px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Result Buttons (C / NC / NO) ── */
        .result-btns {
            display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 6px; margin-bottom: 8px;
        }
        .result-btn {
            padding: 9px 4px;
            border-radius: 8px; border: 2px solid transparent;
            font-size: 0.7rem; font-weight: 700; cursor: pointer;
            display: flex; flex-direction: column; align-items: center; gap: 3px;
            transition: all .15s;
        }
        .result-btn i { font-size: 1rem; }

        .result-btn.c-btn {
            background: var(--compliant-bg); border-color: #86efac; color: var(--accent-green);
        }
        .result-btn.c-btn.active, .result-btn.c-btn:active {
            background: var(--compliant-border); color: #fff; border-color: var(--compliant-border);
        }
        .result-btn.nc-btn {
            background: var(--noncompliant-bg); border-color: #fca5a5; color: var(--accent-red);
        }
        .result-btn.nc-btn.active, .result-btn.nc-btn:active {
            background: var(--accent-red); color: #fff; border-color: var(--accent-red);
        }
        .result-btn.no-btn {
            background: var(--notobs-bg); border-color: var(--border); color: var(--text-muted);
        }
        .result-btn.no-btn.active, .result-btn.no-btn:active {
            background: #64748b; color: #fff; border-color: #64748b;
        }

        .remarks-input {
            font-size: 0.78rem; color: var(--text-main);
            border: 1.5px solid var(--border); border-radius: 7px;
            padding: 8px 10px; width: 100%; resize: none; outline: none;
            background: #f8fafc; font-family: inherit; transition: border-color .2s;
        }
        .remarks-input:focus { border-color: var(--border-focus); background: #fff; }
        .remarks-label {
            font-size: 0.68rem; font-weight: 600; color: var(--text-muted);
            margin-bottom: 4px; display: block;
        }

        /* ── Completion Summary Banner ── */
        .summary-banner {
            display: flex; align-items: center; gap: 12px;
            padding: 12px; border-radius: 10px;
            background: var(--accent-blue-lt); border: 1px solid #bfdbfe;
            margin-bottom: 12px;
        }
        .summary-banner i { font-size: 1.3rem; color: var(--accent-blue); }
        .summary-banner .nums {
            font-size: 1.5rem; font-weight: 800; color: var(--accent-blue);
            line-height: 1;
        }
        .summary-banner .label { font-size: 0.72rem; color: var(--text-muted); font-weight: 500; }

        /* ── Supervisor Notes ── */
        .notes-textarea {
            width: 100%; padding: 10px 12px; font-size: 0.82rem;
            border: 1.5px solid var(--border); border-radius: 8px;
            background: #f8fafc; resize: none; font-family: inherit; outline: none;
            min-height: 80px; transition: border-color .2s;
        }
        .notes-textarea:focus { border-color: var(--border-focus); background: #fff; }

        /* ── Submit Button ── */
        .btn-submit {
            width: 100%; padding: 15px;
            background: linear-gradient(135deg, var(--accent-green), #16a34a);
            color: #fff; font-size: 1rem; font-weight: 800;
            border: none; border-radius: 10px; cursor: pointer;
            box-shadow: 0 4px 16px rgba(21,128,61,0.25);
            transition: transform .15s, opacity .2s;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            letter-spacing: -0.01em;
        }
        .btn-submit:active { transform: scale(0.98); opacity: .9; }
        .btn-submit:disabled { background: #9ca3af; box-shadow: none; cursor: not-allowed; }

        /* ── Alert ── */
        .alert {
            padding: 12px 14px; border-radius: 8px;
            font-size: 0.8rem; font-weight: 600;
            display: flex; gap: 8px; align-items: flex-start;
            margin-bottom: 10px;
        }
        .alert-warning { background: var(--accent-amber-lt); border: 1px solid #fcd34d; color: #92400e; }
        .alert-error   { background: var(--accent-red-lt); border: 1px solid #fca5a5; color: #991b1b; }
        .alert-success { background: var(--accent-green-lt); border: 1px solid #86efac; color: #166534; }

        /* ── Loading Spinner ── */
        .spinner {
            width: 20px; height: 20px;
            border: 2.5px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin .6s linear infinite;
            display: inline-block;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ── Observation Counter Badge ── */
        .obs-badge {
            display: inline-flex; align-items: center; gap: 5px;
            background: #fef3c7; color: #92400e;
            border: 1px solid #fcd34d; border-radius: 20px;
            font-size: 0.7rem; font-weight: 700;
            padding: 3px 10px;
        }
        .obs-badge.first { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }

        /* ── Section divider ── */
        .divider {
            height: 1px; background: var(--border); margin: 14px 0;
        }

        /* ── Responsive ── */
        @media (min-width: 500px) {
            body { padding: 20px 16px 60px; }
            .card { padding: 20px; }
        }

        /* Hidden state */
        .hidden { display: none !important; }

        /* ── Floating Progress Indicator ── */
        .float-progress {
            position: fixed; bottom: 16px; left: 50%; transform: translateX(-50%);
            background: rgba(15,23,42,0.92); color: #fff;
            padding: 10px 20px; border-radius: 30px;
            font-size: 0.78rem; font-weight: 700;
            display: flex; align-items: center; gap: 8px;
            backdrop-filter: blur(8px);
            box-shadow: 0 4px 20px rgba(15,23,42,0.3);
            z-index: 1000;
            transition: opacity .3s;
        }
        .float-progress .dot { width: 8px; height: 8px; border-radius: 50%; }
        .dot-green  { background: #4ade80; }
        .dot-yellow { background: #fbbf24; }
    </style>
</head>
<body>

<div class="portal-wrap">

    <!-- ══ TOP CORPORATE PORTAL HEADER ══ -->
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

    <!-- ══ OBSERVATION CARD HEADER WITH CIRCULAR TND LOGO ══ -->
    <div class="header card" style="background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%); border: 1.5px solid #cbd5e1; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06); text-align: center; padding: 18px 16px; margin-bottom: 16px; border-radius: 12px;">
        <div style="margin-bottom: 8px;">
            <img src="{{ asset('TND_logo.jpg') }}" alt="TND Logo" style="width: 58px; height: 58px; border-radius: 50%; clip-path: circle(50%); object-fit: cover; box-shadow: 0 3px 8px rgba(0,40,133,0.18); border: 2.5px solid #ffffff; display: inline-block;">
        </div>
        <div style="font-size: 9.5pt; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 4px;">
            Training And Development Department
        </div>
        <h1 style="font-size: 1.2rem; font-weight: 900; color: #004085; letter-spacing: -0.02em; line-height: 1.3; margin-bottom: 6px;">
            On-The-Job (OJT) Observation Checklist
        </h1>
        <div>
            <span style="display: inline-block; background: #e0f2fe; color: #004085; border: 1px solid #bae6fd; font-size: 7.5pt; font-weight: 800; padding: 2px 12px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.5px;">
                SUPERVISOR FLOOR ASSESSMENT &bull; JOB OBSERVATION PORTAL
            </span>
        </div>
    </div>

    <!-- ══ STEP 1: IDENTIFICATION FORM ══ -->
    <div class="card" id="step-identify">
        <div class="section-label"><i class="fas fa-id-card" style="margin-right:5px;"></i>Step 1 — Session Identification</div>

        <div id="identify-error" class="alert alert-error hidden">
            <i class="fas fa-exclamation-circle" style="flex-shrink:0;margin-top:1px;"></i>
            <span id="identify-error-msg"></span>
        </div>

        <div class="form-group">
            <label>Training Session (TRS) <span class="req">*</span></label>
            <input type="text" id="inp-trs" class="form-control" placeholder="e.g. TRS2025/001"
                   value="{{ $trs ?? '' }}" style="text-transform:uppercase;"
                   oninput="this.value=this.value.toUpperCase()">
        </div>
        <div class="form-group">
            <label>Supervisor Employee No. <span class="req">*</span></label>
            <input type="text" id="inp-supervisor" class="form-control" placeholder="e.g. E00123"
                   value="{{ $supervisor ?? '' }}"
                   style="text-transform:uppercase;" oninput="this.value=this.value.toUpperCase()">
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label>Trainee Employee No. <span class="req">*</span></label>
            <input type="text" id="inp-trainee" class="form-control" placeholder="e.g. E00456"
                   value="{{ $trainee ?? '' }}"
                   style="text-transform:uppercase;" oninput="this.value=this.value.toUpperCase()">
        </div>

        <div style="margin-top:14px;">
            <button class="btn-verify" id="btn-verify" onclick="verifyAndLoad()">
                <i class="fas fa-search"></i> Verify &amp; Load Checklist
            </button>
        </div>
    </div>

    <!-- ══ STEP 2: EVALUATION FORM (hidden until verify) ══ -->
    <div id="step-evaluate" class="hidden">

        <!-- Session Info -->
        <div class="card" id="session-info-card">
            <div class="session-card">
                <div class="trs-badge" id="disp-trs">TRS</div>
                <div class="title" id="disp-title">—</div>
                <div class="meta" id="disp-meta">—</div>
            </div>
            <div class="people-row" style="margin-top:10px;">
                <div class="person-card">
                    <div class="role-tag"><i class="fas fa-user-tie"></i> Supervisor</div>
                    <div class="emp-no" id="disp-sup-empno">—</div>
                    <div class="emp-name" id="disp-sup-name">—</div>
                </div>
                <div class="person-card">
                    <div class="role-tag"><i class="fas fa-user-graduate"></i> Trainee</div>
                    <div class="emp-no" id="disp-trainee-empno">—</div>
                    <div class="emp-name" id="disp-trainee-name">—</div>
                </div>
            </div>
            <div style="margin-top:10px; display:flex; align-items:center; justify-content:space-between;">
                <div id="obs-number-badge" class="obs-badge first">
                    <i class="fas fa-hashtag"></i> <span id="disp-obs-num">1</span> Observation
                </div>
                <div style="font-size:0.7rem; color:var(--text-muted);">
                    <i class="fas fa-calendar-day"></i>
                    <span id="disp-eval-date">Today</span>
                </div>
            </div>
        </div>

        <!-- Progress -->
        <div class="card" id="progress-card">
            <div class="section-label"><i class="fas fa-tasks" style="margin-right:5px;"></i>Completion Progress</div>
            <div class="progress-track">
                <div class="progress-fill" id="progress-bar" style="width:0%"></div>
            </div>
            <div class="progress-label">
                <span>Evaluated: <span class="cnt" id="prog-done">0</span> of <span class="cnt" id="prog-total">0</span></span>
                <span class="cnt" id="prog-pct">0%</span>
            </div>
            <div style="margin-top:10px;">
                <div class="filter-tabs">
                    <button class="filter-tab active" onclick="filterItems('all', this)">All</button>
                    <button class="filter-tab" onclick="filterItems('COMPLIANT', this)">
                        <i class="fas fa-check"></i> C
                    </button>
                    <button class="filter-tab" onclick="filterItems('NON_COMPLIANT', this)">
                        <i class="fas fa-times"></i> NC
                    </button>
                    <button class="filter-tab" onclick="filterItems('NOT_OBSERVED', this)">
                        <i class="fas fa-eye-slash"></i> N/O
                    </button>
                </div>
            </div>
        </div>

        <!-- Checklist Items -->
        <div class="card" id="checklist-card">
            <div class="section-label"><i class="fas fa-list-ul" style="margin-right:5px;"></i>Observation Checklist</div>
            <div class="checklist-items" id="checklist-container">
                <!-- Injected by JS -->
            </div>
        </div>

        <!-- Supervisor Notes + Location -->
        <div class="card" id="notes-card">
            <div class="section-label"><i class="fas fa-map-marker-alt" style="margin-right:5px;"></i>Evaluation Details</div>
            <div class="form-group">
                <label>Evaluation Location</label>
                <input type="text" id="inp-location" class="form-control" placeholder="e.g. Filling Floor A, Cleanroom Zone 3">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label>Supervisor Notes <span style="font-weight:400; color:var(--text-muted);">(optional)</span></label>
                <textarea id="inp-notes" class="notes-textarea" rows="3"
                          placeholder="Any observations, context, or follow-up actions..."></textarea>
            </div>
        </div>

        <!-- Summary + Submit -->
        <div class="card" id="submit-card">
            <div class="section-label"><i class="fas fa-flag-checkered" style="margin-right:5px;"></i>Evaluation Summary</div>

            <div id="submit-warning" class="alert alert-warning hidden">
                <i class="fas fa-exclamation-triangle" style="flex-shrink:0;margin-top:1px;"></i>
                <span id="submit-warning-msg"></span>
            </div>

            <div class="summary-banner" id="summary-banner">
                <i class="fas fa-chart-pie"></i>
                <div>
                    <div class="nums" id="sum-rate">—</div>
                    <div class="label">Compliance Rate</div>
                </div>
                <div style="margin-left:auto; text-align:right;">
                    <div style="font-size:0.75rem; font-weight:700;">
                        <span style="color:var(--accent-green);" id="sum-compliant">0</span> Compliant &nbsp;
                        <span style="color:var(--accent-red);" id="sum-nc">0</span> Non-Compliant &nbsp;
                        <span style="color:#94a3b8;" id="sum-no">0</span> Not Observed
                    </div>
                    <div class="label" style="margin-top:3px;" id="sum-verdict">—</div>
                </div>
            </div>

            <button class="btn-submit" id="btn-submit" onclick="submitObservation()" disabled>
                <i class="fas fa-paper-plane"></i>
                Submit Observation
            </button>
            <p style="text-align:center; font-size:0.68rem; color:var(--text-muted); margin-top:8px;">
                <i class="fas fa-lock" style="margin-right:3px;"></i>Submission is final and will be recorded in the training system.
            </p>
        </div>

    </div><!-- /step-evaluate -->

</div><!-- /portal-wrap -->

<!-- Floating progress indicator -->
<div class="float-progress hidden" id="float-progress">
    <div class="dot" id="float-dot"></div>
    <span id="float-text">0 / 0 evaluated</span>
</div>

<script>
// ── State ──────────────────────────────────────────────────────────────────
let state = {
    trs: '',
    supervisorEmpNo: '',
    traineeEmpNo: '',
    userTrainingId: null,
    observationNumber: 1,
    checklist: [],         // [{task_description, criteria, result, remarks}]
    sessionData: null,
};

const CSRF = document.querySelector('meta[name=csrf-token]').content;

// ── Utilities ──────────────────────────────────────────────────────────────
function el(id) { return document.getElementById(id); }

function setBtn(id, loading = false, text = '', icon = '') {
    const btn = el(id);
    if (loading) {
        btn.disabled = true;
        btn.innerHTML = `<span class="spinner"></span> ${text || 'Loading...'}`;
    } else {
        btn.disabled = false;
        btn.innerHTML = `${icon ? '<i class="' + icon + '"></i>' : ''} ${text}`;
    }
}

function showError(msg) {
    el('identify-error-msg').textContent = msg;
    el('identify-error').classList.remove('hidden');
    el('identify-error').scrollIntoView({behavior:'smooth', block:'nearest'});
}
function hideError() { el('identify-error').classList.add('hidden'); }

// ── Step 1: Verify ─────────────────────────────────────────────────────────
async function verifyAndLoad() {
    const trs        = el('inp-trs').value.trim();
    const supervisor = el('inp-supervisor').value.trim();
    const trainee    = el('inp-trainee').value.trim();

    if (!supervisor || !trainee) {
        showError('Supervisor Employee No. and Trainee Employee No. are required.');
        return;
    }

    hideError();
    setBtn('btn-verify', true, 'Verifying...');

    try {
        const res = await fetch("{{ route('observation.verify') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                trs, supervisor_emp_no: supervisor, trainee_emp_no: trainee
            }),
        });

        const data = await res.json();

        if (!data.success) {
            showError(data.message || 'Verification failed.');
            setBtn('btn-verify', false, 'Verify & Load Checklist', 'fas fa-search');
            return;
        }

        // Populate state
        state.trs             = trs;
        state.supervisorEmpNo = supervisor;
        state.traineeEmpNo    = trainee;
        state.userTrainingId  = data.user_training_id;
        state.observationNumber = data.observation_number;
        state.sessionData     = data;

        // Load checklist template
        state.checklist = data.checklist_template.map(t => ({
            task_description: t.task_description,
            criteria: t.criteria || '',
            result: 'NOT_OBSERVED',
            remarks: '',
        }));

        // Populate UI
        populateSessionInfo(data);
        renderChecklist();
        updateProgress();
        updateSummary();

        // Show evaluation form
        el('step-evaluate').classList.remove('hidden');
        el('step-evaluate').scrollIntoView({behavior:'smooth'});
        el('float-progress').classList.remove('hidden');

        setBtn('btn-verify', false, 'Verified ✓', 'fas fa-check-circle');
        el('btn-verify').style.background = 'linear-gradient(135deg, #15803d, #16a34a)';

    } catch (err) {
        showError('Connection error. Please check your internet and try again.');
        setBtn('btn-verify', false, 'Verify & Load Checklist', 'fas fa-search');
    }
}

// ── Populate Session Info ──────────────────────────────────────────────────
function populateSessionInfo(data) {
    el('disp-trs').textContent        = data.session.trs;
    el('disp-title').textContent      = data.session.title;
    el('disp-meta').textContent       = `${data.session.date}  •  ${data.session.venue}`;
    el('disp-sup-empno').textContent  = data.supervisor.emp_no;
    el('disp-sup-name').textContent   = data.supervisor.name;
    el('disp-trainee-empno').textContent = data.trainee.emp_no;
    el('disp-trainee-name').textContent  = data.trainee.name;
    el('disp-obs-num').textContent    = data.observation_number;
    el('disp-eval-date').textContent  = new Date().toLocaleDateString('en-GB', {day:'2-digit', month:'short', year:'numeric'});

    const badge = el('obs-number-badge');
    if (data.observation_number > 1) {
        badge.classList.remove('first');
        badge.style.background = '#fef3c7';
        badge.style.color = '#92400e';
        badge.style.borderColor = '#fcd34d';
    }
}

// ── Render Checklist ───────────────────────────────────────────────────────
function renderChecklist() {
    const container = el('checklist-container');
    container.innerHTML = '';
    el('prog-total').textContent = state.checklist.length;

    state.checklist.forEach((item, idx) => {
        const div = document.createElement('div');
        div.className = 'checklist-item';
        div.id = `item-${idx}`;
        div.dataset.result = item.result;

        const statusIcon = getStatusIcon(item.result);
        const itemNumClass = item.result === 'NOT_OBSERVED' ? '' : (item.result === 'COMPLIANT' ? 'is-compliant' : 'is-noncompliant');

        div.innerHTML = `
            <div class="item-header" onclick="toggleItem(${idx})">
                <div class="item-number">${idx + 1}</div>
                <div class="item-text">
                    <div class="item-task">${escHtml(item.task_description)}</div>
                    ${item.criteria ? `<div class="item-criteria"><i class="fas fa-info-circle" style="margin-right:3px;"></i>${escHtml(item.criteria)}</div>` : ''}
                </div>
                <div class="item-status-icon ${statusIcon.cls}" id="icon-${idx}">${statusIcon.html}</div>
            </div>
            <div class="item-controls" id="controls-${idx}">
                <div class="result-btns">
                    <button class="result-btn c-btn ${item.result === 'COMPLIANT' ? 'active' : ''}"
                            onclick="setResult(${idx}, 'COMPLIANT', this); event.stopPropagation();">
                        <i class="fas fa-check-circle"></i> Compliant
                    </button>
                    <button class="result-btn nc-btn ${item.result === 'NON_COMPLIANT' ? 'active' : ''}"
                            onclick="setResult(${idx}, 'NON_COMPLIANT', this); event.stopPropagation();">
                        <i class="fas fa-times-circle"></i> Non-Compliant
                    </button>
                    <button class="result-btn no-btn ${item.result === 'NOT_OBSERVED' ? 'active' : ''}"
                            onclick="setResult(${idx}, 'NOT_OBSERVED', this); event.stopPropagation();">
                        <i class="fas fa-eye-slash"></i> Not Observed
                    </button>
                </div>
                <label class="remarks-label"><i class="fas fa-comment-alt" style="margin-right:3px;"></i>Remarks (optional)</label>
                <textarea class="remarks-input" rows="2" placeholder="Add any specific observations or notes..."
                          oninput="setRemarks(${idx}, this.value)">${escHtml(item.remarks)}</textarea>
            </div>`;

        updateItemClasses(div, item.result);
        container.appendChild(div);
    });
}

function toggleItem(idx) {
    const controls = el(`controls-${idx}`);
    controls.classList.toggle('visible');
}

function setResult(idx, result, btnEl) {
    state.checklist[idx].result = result;

    // Update button states
    const btns = btnEl.closest('.result-btns').querySelectorAll('.result-btn');
    btns.forEach(b => b.classList.remove('active'));
    btnEl.classList.add('active');

    // Update item visual state
    const itemDiv = el(`item-${idx}`);
    updateItemClasses(itemDiv, result);
    itemDiv.dataset.result = result;

    // Update status icon
    const statusIcon = getStatusIcon(result);
    const iconEl = el(`icon-${idx}`);
    iconEl.className = `item-status-icon ${statusIcon.cls}`;
    iconEl.innerHTML = statusIcon.html;

    // Auto-close item if result is set (except NC which needs remarks)
    if (result !== 'NON_COMPLIANT') {
        setTimeout(() => el(`controls-${idx}`).classList.remove('visible'), 400);
    }

    updateProgress();
    updateSummary();
}

function setRemarks(idx, val) {
    state.checklist[idx].remarks = val;
}

function updateItemClasses(div, result) {
    div.classList.remove('is-compliant', 'is-noncompliant', 'is-notobserved');
    if (result === 'COMPLIANT')     div.classList.add('is-compliant');
    if (result === 'NON_COMPLIANT') div.classList.add('is-noncompliant');
    if (result === 'NOT_OBSERVED')  div.classList.add('is-notobserved');
}

function getStatusIcon(result) {
    if (result === 'COMPLIANT')     return { cls: 'icon-compliant',    html: '<i class="fas fa-check-circle"></i>' };
    if (result === 'NON_COMPLIANT') return { cls: 'icon-noncompliant', html: '<i class="fas fa-times-circle"></i>' };
    return { cls: 'icon-notobserved', html: '<i class="fas fa-circle" style="font-size:.5rem;opacity:.4;"></i>' };
}

// ── Filter ─────────────────────────────────────────────────────────────────
function filterItems(filter, tabEl) {
    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
    tabEl.classList.add('active');

    document.querySelectorAll('.checklist-item').forEach(item => {
        if (filter === 'all' || item.dataset.result === filter) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
}

// ── Progress ───────────────────────────────────────────────────────────────
function updateProgress() {
    const total    = state.checklist.length;
    const done     = state.checklist.filter(i => i.result !== 'NOT_OBSERVED').length;
    const pct      = total > 0 ? Math.round((done / total) * 100) : 0;

    el('prog-done').textContent = done;
    el('prog-total').textContent = total;
    el('prog-pct').textContent  = pct + '%';
    el('progress-bar').style.width = pct + '%';

    // Floating indicator
    el('float-text').textContent = `${done} / ${total} evaluated`;
    const dot = el('float-dot');
    if (done === total) { dot.className = 'dot dot-green'; }
    else                { dot.className = 'dot dot-yellow'; }

    // Enable submit only when all items evaluated
    const allDone = done === total;
    el('btn-submit').disabled = !allDone;

    if (!allDone) {
        el('submit-warning-msg').textContent = `${total - done} item(s) still marked as "Not Observed". Please evaluate all checklist items before submitting.`;
        el('submit-warning').classList.remove('hidden');
    } else {
        el('submit-warning').classList.add('hidden');
    }
}

// ── Summary ────────────────────────────────────────────────────────────────
function updateSummary() {
    const c  = state.checklist.filter(i => i.result === 'COMPLIANT').length;
    const nc = state.checklist.filter(i => i.result === 'NON_COMPLIANT').length;
    const no = state.checklist.filter(i => i.result === 'NOT_OBSERVED').length;
    const evaluated = c + nc;
    const rate = evaluated > 0 ? Math.round((c / evaluated) * 100) : 0;

    el('sum-compliant').textContent = c;
    el('sum-nc').textContent        = nc;
    el('sum-no').textContent        = no;
    el('sum-rate').textContent      = evaluated > 0 ? rate + '%' : '—';

    const verdict = (nc === 0 && evaluated > 0) ? '✅ COMPETENT' : (nc > 0 ? '❌ NOT YET COMPETENT' : '—');
    el('sum-verdict').textContent   = verdict;
    el('sum-verdict').style.color   = nc === 0 && evaluated > 0 ? 'var(--accent-green)' : 'var(--accent-red)';
}

// ── Submit ─────────────────────────────────────────────────────────────────
async function submitObservation() {
    const notDone = state.checklist.filter(i => i.result === 'NOT_OBSERVED').length;
    if (notDone > 0) {
        Swal.fire({ icon: 'warning', title: 'Incomplete', text: `${notDone} item(s) are still "Not Observed". Please evaluate all items.`, confirmButtonColor: '#1e40af' });
        return;
    }

    const confirmed = await Swal.fire({
        icon: 'question',
        title: 'Submit Observation?',
        text: 'This will be recorded permanently in the training system.',
        showCancelButton: true,
        confirmButtonText: 'Yes, Submit',
        cancelButtonText: 'Review Again',
        confirmButtonColor: '#15803d',
        cancelButtonColor: '#6b7280',
    });
    if (!confirmed.isConfirmed) return;

    setBtn('btn-submit', true, 'Submitting...');

    const payload = {
        trs:                  state.trs,
        supervisor_emp_no:    state.supervisorEmpNo,
        trainee_emp_no:       state.traineeEmpNo,
        evaluation_date:      new Date().toISOString(),
        evaluation_location:  el('inp-location').value.trim(),
        supervisor_notes:     el('inp-notes').value.trim(),
        checklist:            state.checklist,
    };

    try {
        const res = await fetch("{{ route('observation.submit') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        });

        const data = await res.json();

        if (!data.success) {
            Swal.fire({ icon: 'error', title: 'Submission Failed', text: data.message || 'Please try again.', confirmButtonColor: '#dc2626' });
            setBtn('btn-submit', false, 'Submit Observation', 'fas fa-paper-plane');
            return;
        }

        // ── Success screen ──
        const isCompetent = data.is_competent;
        Swal.fire({
            icon: isCompetent ? 'success' : 'info',
            title: isCompetent ? '✅ Competent' : '⚠️ Not Yet Competent',
            html: `
                <div style="text-align:center; font-family:Inter,sans-serif;">
                    <div style="font-size:2rem; font-weight:800; color:${isCompetent ? '#15803d' : '#d97706'}; margin:8px 0;">
                        ${data.compliance_rate}%
                    </div>
                    <div style="font-size:0.85rem; color:#4b5563;">
                        <b>${data.compliant_tasks}</b> of <b>${data.total_tasks}</b> tasks compliant
                    </div>
                    <div style="margin-top:8px; font-size:0.78rem; color:#6b7280;">
                        Observation #${state.observationNumber} recorded.<br>
                        ${!isCompetent ? 'A re-observation will be scheduled.' : 'Training record updated.'}
                    </div>
                </div>`,
            confirmButtonText: 'Done',
            confirmButtonColor: isCompetent ? '#15803d' : '#1e40af',
        }).then(() => {
            // Redirect to result page
            window.location.href = `{{ route('observation.result', ['id' => ':id']) }}`.replace(':id', data.observation_id);
        });

    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Network Error', text: 'Could not reach the server. Please try again.', confirmButtonColor: '#dc2626' });
        setBtn('btn-submit', false, 'Submit Observation', 'fas fa-paper-plane');
    }
}

// ── Escape HTML ────────────────────────────────────────────────────────────
function escHtml(str) {
    return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// ── Auto-fill and Auto-verify from URL ──────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const urlTrs = params.get('trs');
    const urlSupervisor = params.get('supervisor');
    const urlTrainee = params.get('trainee');

    if (urlTrs) el('inp-trs').value = urlTrs.toUpperCase().trim();
    if (urlSupervisor) el('inp-supervisor').value = urlSupervisor.toUpperCase().trim();
    if (urlTrainee) el('inp-trainee').value = urlTrainee.toUpperCase().trim();

    if (el('inp-trs').value && el('inp-supervisor').value && el('inp-trainee').value) {
        verifyAndLoad();
    }
});
</script>

</body>
</html>
